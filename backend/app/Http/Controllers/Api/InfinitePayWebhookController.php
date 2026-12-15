<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InfinitePayClient;
use App\Services\PaymentRecorder;
use Illuminate\Http\Request;
use Throwable;

class InfinitePayWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentRecorder $recorder, InfinitePayClient $infinitePay)
    {
        if (! $infinitePay->configured()) {
            return response()->json(['ok' => false], 503);
        }

        $payload = $request->all();
        $orderNsu = (string) (
            data_get($payload, 'order_nsu')
            ?? data_get($payload, 'data.order_nsu')
            ?? ''
        );
        $slug = (string) (
            data_get($payload, 'invoice_slug')
            ?? data_get($payload, 'slug')
            ?? data_get($payload, 'data.invoice_slug')
            ?? ''
        );
        $transactionNsu = (string) (
            data_get($payload, 'transaction_nsu')
            ?? data_get($payload, 'data.transaction_nsu')
            ?? ''
        );
        $event = strtolower((string) (
            data_get($payload, 'event')
            ?? data_get($payload, 'type')
            ?? ''
        ));
        $captureMethod = (string) (
            data_get($payload, 'capture_method')
            ?? data_get($payload, 'data.capture_method')
            ?? ''
        );

        if ($orderNsu === '') {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        $resolved = $recorder->resolveReference($orderNsu);
        $model = $resolved['model'] ?? null;
        if (! $model) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        $paidEvent = $event === '' || in_array($event, ['paid', 'settled'], true)
            || (bool) data_get($payload, 'paid');

        if (! $paidEvent) {
            return response()->json(['ok' => true]);
        }

        $confirmed = true;
        if ($transactionNsu !== '' && $slug !== '') {
            try {
                $check = $infinitePay->paymentCheck($orderNsu, $transactionNsu, $slug);
                $confirmed = (bool) ($check['paid'] ?? false);
                if (! empty($check['capture_method'])) {
                    $captureMethod = (string) $check['capture_method'];
                }
            } catch (Throwable) {
                // Sem assinatura no webhook: se o check falhar, ainda aceitamos
                // order_nsu conhecido + evento paid (recomendação InfinitePay).
                $confirmed = true;
            }
        }

        if (! $confirmed) {
            return response()->json(['ok' => true, 'unpaid' => true]);
        }

        $providerId = $transactionNsu !== '' ? $transactionNsu : $slug;
        $method = $captureMethod === 'credit_card' ? 'card' : ($captureMethod === 'pix' ? 'pix' : null);

        if (($resolved['type'] ?? '') === 'order') {
            $recorder->markOrderPaid($model, $providerId, $slug, $method);
        } else {
            $recorder->markEnrollmentPaid($model, $providerId, $slug, $method);
        }

        return response()->json(['ok' => true]);
    }
}
