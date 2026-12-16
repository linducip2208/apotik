<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosHeldCart extends Model
{
    protected $fillable = ['outlet_id', 'user_id', 'label', 'customer_id', 'prescription_id', 'payload'];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payloadArray(): array
    {
        return json_decode((string) $this->payload, true) ?: [];
    }
}
