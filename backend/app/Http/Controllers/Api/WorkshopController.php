<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Workshop;
use App\Models\WorkshopEnrollment;
use App\Services\InfinitePayClient;
use App\Services\PaymentRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class WorkshopController extends Controller
{
    public function index()
    {
        $items = Workshop::query()
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->withCount(['enrollments as occupied_count' => fn ($query) => $query->occupying()])
            ->get()
            ->map(fn (Workshop $workshop) => $workshop->toPublic())
            ->values();

        return response()->json(['items' => $items]);
    }

    public function show(string $slug)
    {
        $workshop = Workshop::query()
            ->where('slug', $slug)
            ->where('active', true)
            ->withCount(['enrollments as occupied_count' => fn ($query) => $query->occupying()])
            ->firstOrFail();

        return response()->json($workshop->toPublic());
    }

    public function enroll(Request $request, string $slug, InfinitePayClient $infinitePay)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['required', 'string', 'max:40'],
            'cpf' => ['nullable', 'string', 'max:14'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:pix,card'],
        ]);

        $cpf = preg_replace('/\D+/', '', (string) ($data['cpf'] ?? '')) ?: null;
        if ($cpf !== null && strlen($cpf) !== 11) {
            return response()->json(['message' => 'Informe um CPF válido com 11 dígitos.'], 422);
        }

        if (! $infinitePay->configured()) {
            return response()->json(['message' => 'Pagamento indisponível. Configure a InfinitePay no painel.'], 503);
        }

        $created = DB::transaction(function () use ($slug, $data, $cpf) {
            $workshop = Workshop::query()
                ->where('slug', $slug)
                ->where('active', true)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $workshop->hasOpenSpot()) {
                return ['error' => 'Esta oficina está com as vagas esgotadas.', 'status' => 409];
            }

            $enrollment = WorkshopEnrollment::query()->create([
                'workshop_id' => $workshop->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'cpf' => $cpf,
                'notes' => $data['notes'] ?? null,
                'status' => 'aguardando_pagamento',
                'payment_method' => $data['payment_method'],
                'payment_status' => 'waiting',
                'amount_cents' => $workshop->price_cents,
            ]);

            $enrollment->forceFill([
                'reference' => 'OF-'.str_pad((string) $enrollment->id, 5, '0', STR_PAD_LEFT),
            ])->save();

            return ['workshop' => $workshop, 'enrollment' => $enrollment];
        });

        if (isset($created['error'])) {
            return response()->json(['message' => $created['error']], $created['status']);
        }

        $workshop = $created['workshop'];
        $enrollment = $created['enrollment'];

        $returnUrl = url('/oficinas/pagamento.html?enrollment='.$enrollment->id);
        $webhookUrl = url('/api/infinitepay/webhook');
        $pixPercent = max(0, min(90, (int) Setting::getValue('pix_percent', '5')));

        try {
            $checkout = $infinitePay->createCheckout([
                'order_nsu' => $enrollment->reference,
                'name' => $enrollment->name,
                'email' => $enrollment->email,
                'phone' => $enrollment->phone,
                'redirect_url' => $returnUrl,
                'webhook_url' => $webhookUrl,
                'payment_method' => $data['payment_method'],
                'pix_percent' => $data['payment_method'] === 'pix' ? $pixPercent : 0,
                'items' => [[
                    'description' => 'Oficina '.$workshop->title,
                    'quantity' => 1,
                    'price' => $workshop->price_cents,
                ]],
            ]);

            $enrollment->forceFill([
                'infinitepay_slug' => $checkout['slug'] ?: $enrollment->infinitepay_slug,
                'payment_url' => $checkout['checkout_url'],
            ])->save();

            return response()->json([
                'ok' => true,
                'enrollmentId' => $enrollment->id,
                'reference' => $enrollment->reference,
                'paymentMethod' => $data['payment_method'],
                'paymentStatus' => $enrollment->payment_status,
                'paymentUrl' => $checkout['checkout_url'],
                'amount' => $enrollment->amount_cents,
                'statusUrl' => url('/api/workshops/enrollments/'.$enrollment->id),
                'message' => 'Inscrição criada. Continue na InfinitePay para pagar.',
            ], 201);
        } catch (Throwable $e) {
            $enrollment->forceFill([
                'status' => 'nova',
                'payment_status' => 'pending',
            ])->save();

            $message = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Não foi possível iniciar o pagamento.';

            return response()->json(['message' => $message], 502);
        }
    }

    public function enrollment(Request $request, WorkshopEnrollment $enrollment, InfinitePayClient $infinitePay, PaymentRecorder $recorder)
    {
        $this->maybeConfirmFromReturn($request, $enrollment, $infinitePay, $recorder);
        $enrollment->refresh();

        return response()->json([
            'id' => $enrollment->id,
            'reference' => $enrollment->reference,
            'status' => $enrollment->status,
            'paymentMethod' => $enrollment->payment_method,
            'paymentStatus' => $enrollment->payment_status,
            'paymentStatusLabel' => $enrollment->paymentStatusLabel(),
            'paymentUrl' => $enrollment->payment_url,
            'amount' => $enrollment->amount_cents,
            'workshop' => $enrollment->workshop?->only(['id', 'title', 'slug']),
            'paidAt' => optional($enrollment->paid_at)?->toIso8601String(),
        ]);
    }

    private function maybeConfirmFromReturn(
        Request $request,
        WorkshopEnrollment $enrollment,
        InfinitePayClient $infinitePay,
        PaymentRecorder $recorder,
    ): void {
        if ($enrollment->payment_status === 'paid') {
            return;
        }

        $orderNsu = (string) $request->query('order_nsu', $enrollment->reference);
        $transactionNsu = (string) $request->query('transaction_nsu', '');
        $slug = (string) $request->query('slug', $enrollment->infinitepay_slug ?? '');

        if ($transactionNsu === '' || $slug === '') {
            return;
        }

        try {
            $check = $infinitePay->paymentCheck($orderNsu, $transactionNsu, $slug);
            if (! ($check['paid'] ?? false)) {
                return;
            }
            $method = ($check['capture_method'] ?? '') === 'credit_card' ? 'card' : 'pix';
            $recorder->markEnrollmentPaid($enrollment, $transactionNsu, $slug, $method);
        } catch (Throwable) {
            // polling continua
        }
    }
}
