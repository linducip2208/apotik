<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsLead extends Model
{
    protected $fillable = [
        'campaign_id', 'outlet_id', 'name', 'email', 'phone', 'subject', 'message',
        'source', 'status', 'admin_notes',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CmsCampaign::class, 'campaign_id');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
