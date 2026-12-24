<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopEnrollment extends Model
{
    protected $fillable = [
        'workshop_id',
        'name',
        'email',
        'phone',
        'cpf',
        'notes',
        'status',
        'payment_method',
        'payment_status',
        'infinitepay_slug',
        'infinitepay_transaction_nsu',
        'pix_qr_text',
        'pix_qr_image',
        'payment_url',
        'reference',
        'amount_cents',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function scopeOccupying($query)
    {
        return $query->where('status', '!=', 'cancelada');
    }

    public function occupiesSpot(): bool
    {
        return $this->status !== 'cancelada';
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
}
