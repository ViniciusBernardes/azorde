<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'received' => 'Pedido recebido',
        'preparing' => 'Em preparo',
        'shipped' => 'Enviado',
        'delivered' => 'Entregue',
        'cancelled' => 'Cancelado',
    ];

    protected $fillable = [
        'user_id', 'number', 'status', 'subtotal_cents', 'shipping_cents', 'discount_cents',
        'shipping_name', 'shipping_days', 'cep', 'address', 'phone', 'tracking_code',
        'payment_method', 'payment_status', 'infinitepay_slug', 'infinitepay_transaction_nsu',
        'pix_qr_text', 'pix_qr_image', 'payment_url', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_cents' => 'integer',
            'shipping_cents' => 'integer',
            'discount_cents' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function totalCents(): int
    {
        return max(0, $this->subtotal_cents + $this->shipping_cents - (int) $this->discount_cents);
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Pago',
            'waiting' => 'Aguardando pagamento',
            'cancelled' => 'Cancelado',
            default => 'Pendente',
        };
    }

    public function canBeRemovedByCustomer(): bool
    {
        return $this->payment_status !== 'paid' && $this->status !== 'shipped' && $this->status !== 'delivered';
    }
}
