<?php

namespace App\Models;

use App\Models\Concerns\HasCmsRevisions;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsArticle extends Model
{
    use HasCmsRevisions, PublishesContent, SoftDeletes;

    protected $table = 'cms_articles';

    protected $fillable = [
        'category_id', 'title', 'slug', 'excerpt', 'content', 'cover', 'status',
        'published_at', 'seo_title', 'seo_description', 'og_image', 'sort_order',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CmsCategory::class, 'category_id');
    }
}
