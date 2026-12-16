<?php

namespace App\Models\Concerns;

use App\Models\CmsRevision;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasCmsRevisions
{
    public function revisions(): MorphMany
    {
        return $this->morphMany(CmsRevision::class, 'revisionable')->latest('id');
    }

    public function saveRevision(string $action = 'update', array $attributes = []): CmsRevision
    {
        $data = $attributes ?: $this->only([
            'title', 'slug', 'excerpt', 'content', 'cover', 'status', 'published_at', 'seo_title',
            'seo_description', 'og_image', 'sort_order', 'category_id', 'subtitle', 'image',
            'cta_label', 'cta_url', 'starts_at', 'ends_at', 'is_active',
        ]);

        return $this->revisions()->create([
            'action' => $action,
            'payload' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_by' => auth()->id(),
        ]);
    }
}
