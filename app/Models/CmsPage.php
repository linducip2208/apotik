<?php

namespace App\Models;

use App\Models\Concerns\HasCmsRevisions;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsPage extends Model
{
    use HasCmsRevisions, PublishesContent, SoftDeletes;

    protected $table = 'cms_pages';

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'status', 'published_at',
        'seo_title', 'seo_description', 'og_image', 'sort_order',
        'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'sort_order' => 'integer',
            'reviewed_by' => 'integer',
        ];
    }

    public function reviewer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }
}
