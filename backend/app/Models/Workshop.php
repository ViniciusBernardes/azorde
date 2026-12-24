<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Workshop extends Model
{
    protected $fillable = [
        'slug',
        'category',
        'title',
        'subtitle',
        'instructor',
        'tagline',
        'schedule_label',
        'sessions',
        'includes',
        'price_cents',
        'pix_key',
        'pix_name',
        'location',
        'observation',
        'whatsapp',
        'cover_image',
        'detail_image',
        'spots',
        'active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sessions' => 'array',
            'includes' => 'array',
            'price_cents' => 'integer',
            'spots' => 'integer',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(WorkshopEnrollment::class);
    }

    public function occupyingEnrollments(): HasMany
    {
        return $this->enrollments()->occupying();
    }

    public function occupiedCount(): int
    {
        if (array_key_exists('occupied_count', $this->attributes)) {
            return (int) $this->attributes['occupied_count'];
        }

        return $this->occupyingEnrollments()->count();
    }

    public function remainingSpots(): ?int
    {
        if ($this->spots === null) {
            return null;
        }

        return max(0, $this->spots - $this->occupiedCount());
    }

    public function hasOpenSpot(): bool
    {
        $remaining = $this->remainingSpots();

        return $remaining === null || $remaining > 0;
    }

    public function imageUrl(?string $path = null): string
    {
        $image = $path ?? $this->cover_image;
        if (! $image) {
            return '';
        }
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://') || str_starts_with($image, '/')) {
            return $image;
        }

        return Storage::url($image);
    }

    public function toPublic(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'category' => $this->category,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'instructor' => $this->instructor,
            'tagline' => $this->tagline,
            'scheduleLabel' => $this->schedule_label,
            'sessions' => $this->sessions ?? [],
            'includes' => $this->includes ?? [],
            'price' => $this->price_cents,
            'pixKey' => $this->pix_key,
            'pixName' => $this->pix_name,
            'location' => $this->location,
            'observation' => $this->observation,
            'whatsapp' => $this->whatsapp,
            'coverImage' => $this->imageUrl($this->cover_image),
            'detailImage' => $this->imageUrl($this->detail_image),
            'spots' => $this->spots,
            'occupied' => $this->occupiedCount(),
            'remaining' => $this->remainingSpots(),
            'full' => ! $this->hasOpenSpot(),
        ];
    }
}
