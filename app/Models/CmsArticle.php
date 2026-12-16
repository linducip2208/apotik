<?php

namespace App\Models;

use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsArticle extends Model
{
    use PublishesContent, SoftDeletes;

    protected $table = 'cms_articles';

    protected $fillable = [
        'category_id', 'title', 'slug', 'excerpt', 'content', 'cover', 'status',
        'published_at', 'seo_title', 'seo_description', 'og_image', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CmsCategory::class, 'category_id');
    }
}
