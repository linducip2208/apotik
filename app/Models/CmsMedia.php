<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CmsMedia extends Model
{
    protected $table = 'cms_media';

    protected $fillable = [
        'filename', 'path', 'disk', 'mime', 'size', 'width', 'height', 'folder', 'alt', 'uploaded_by',
        'webp_path', 'thumb_path',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        if (str_starts_with((string) $this->path, 'http')) {
            return $this->path;
        }

        return asset('storage/'.ltrim((string) $this->path, '/'));
    }

    public function getWebpUrlAttribute(): ?string
    {
        return $this->webp_path ? asset('storage/'.ltrim($this->webp_path, '/')) : null;
    }

    public function getThumbUrlAttribute(): ?string
    {
        return $this->thumb_path ? asset('storage/'.ltrim($this->thumb_path, '/')) : null;
    }

    public function existsOnDisk(): bool
    {
        return Storage::disk($this->disk ?: 'public')->exists((string) $this->path);
    }
}
