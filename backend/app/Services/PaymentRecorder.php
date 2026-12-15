<?php

namespace App\Services;

use App\Models\CustomerNotice;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\WorkshopEnrollment;
use Illuminate\Support\Facades\DB;

class PaymentRecorder
{
    public function markOrderPaid(
        Order $order,
        ?string $transactionNsu = null,
        ?string $slug = null,
        ?string $method = null,
    ): void {
        if ($order->payment_status === 'paid') {
            return;
        }

        DB::transaction(function () use ($order, $transactionNsu, $slug, $method) {
            $order->forceFill([
                'payment_status' => 'paid',
                'paid_at' => now(),
                'infinitepay_transaction_nsu' => $transactionNsu ?: $order->infinitepay_transaction_nsu,
                'infinitepay_slug' => $slug ?: $order->infinitepay_slug,
                'payment_method' => $method ?: $order->payment_method,
            ])->save();

            OrderEvent::query()->create([
                'order_id' => $order->id,
                'status' => $order->status,
                'message' => 'Pagamento confirmado via InfinitePay.',
            ]);

            CustomerNotice::query()->create([
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'title' => 'Pagamento confirmado',
                'body' => 'Recebemos o pagamento do pedido '.$order->number.'.',
            ]);
        });
    }

    public function markEnrollmentPaid(
        WorkshopEnrollment $enrollment,
        ?string $transactionNsu = null,
        ?string $slug = null,
        ?string $method = null,
    ): void {
        if ($enrollment->payment_status === 'paid') {
            return;
        }

        $enrollment->forceFill([
            'payment_status' => 'paid',
            'status' => 'confirmada',
            'paid_at' => now(),
            'infinitepay_transaction_nsu' => $transactionNsu ?: $enrollment->infinitepay_transaction_nsu,
            'infinitepay_slug' => $slug ?: $enrollment->infinitepay_slug,
            'payment_method' => $method ?: $enrollment->payment_method,
        ])->save();
    }

    public function resolveReference(string $reference): array
    {
        $reference = trim($reference);
        if (str_starts_with($reference, 'AZ-')) {
            $order = Order::query()->where('number', $reference)->first();

            return ['type' => 'order', 'model' => $order];
        }

        if (str_starts_with($reference, 'OF-')) {
            $enrollment = WorkshopEnrollment::query()->where('reference', $reference)->first();

            return ['type' => 'enrollment', 'model' => $enrollment];
        }

        $order = Order::query()->where('number', $reference)->first();
        if ($order) {
            return ['type' => 'order', 'model' => $order];
        }

        $enrollment = WorkshopEnrollment::query()->where('reference', $reference)->first();

        return ['type' => 'enrollment', 'model' => $enrollment];
    }
}
