<?php

namespace App\Models;

use App\Models\Concerns\HasCmsRevisions;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsCampaign extends Model
{
    use HasCmsRevisions, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'subtitle', 'content', 'image', 'cta_label', 'cta_url',
        'starts_at', 'ends_at', 'is_active',
        'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'reviewed_by' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(CmsLead::class, 'campaign_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('id');
    }

    public function isLive(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        return ! $this->ends_at || ! $this->ends_at->isPast();
    }

    protected static function booted(): void
    {
        static::saving(function (CmsCampaign $campaign) {
            if (blank($campaign->slug) && filled($campaign->title)) {
                $base = \Illuminate\Support\Str::slug($campaign->title) ?: 'campaign';
                $slug = $base;
                $i = 2;
                while (static::withTrashed()->where('slug', $slug)->when($campaign->id, fn ($q) => $q->where('id', '!=', $campaign->id))->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $campaign->slug = $slug;
            }
            if (is_string($campaign->content)) {
                $campaign->content = \App\Support\HtmlSanitizer::clean($campaign->content);
            }
        });
    }
}
