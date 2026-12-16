<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CmsRevision extends Model
{
    protected $fillable = ['revisionable_type', 'revisionable_id', 'action', 'payload', 'created_by'];

    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payloadArray(): array
    {
        return json_decode((string) $this->payload, true) ?: [];
    }
}
