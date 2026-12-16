<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsExperiment extends Model
{
    protected $fillable = [
        'key', 'name', 'setting_key', 'variant_a', 'variant_b', 'is_active',
        'starts_at', 'ends_at', 'impressions_a', 'impressions_b', 'clicks_a', 'clicks_b',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'impressions_a' => 'integer',
            'impressions_b' => 'integer',
            'clicks_a' => 'integer',
            'clicks_b' => 'integer',
        ];
    }

    public function scopeActive(Builder $query, string $settingKey = 'hero_title'): Builder
    {
        $now = now();

        return $query->where('is_active', true)->where('setting_key', $settingKey)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderByDesc('id');
    }

    public function isActiveNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        return ! $this->ends_at || ! $this->ends_at->isPast();
    }

    public function variantValue(string $variant): string
    {
        return $variant === 'b' ? (string) $this->variant_b : (string) $this->variant_a;
    }

    public function impressions(string $variant): int
    {
        return (int) ($variant === 'b' ? $this->impressions_b : $this->impressions_a);
    }

    public function clicks(string $variant): int
    {
        return (int) ($variant === 'b' ? $this->clicks_b : $this->clicks_a);
    }
}
