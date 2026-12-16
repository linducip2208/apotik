<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompoundingPreparation extends Model
{
    use HasFactory, HasOutletScope, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_DISPENSED = 'dispensed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'preparation_number', 'outlet_id', 'prescription_id', 'customer_id',
        'preparation_type', 'name', 'quantity', 'unit_label', 'packaging_cost',
        'service_fee', 'ingredient_cost', 'total_cost', 'price', 'status',
        'requested_by', 'verified_by', 'verified_at', 'dispensed_at', 'dispensed_by',
        'idempotency_key', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'packaging_cost' => 'decimal:2',
            'service_fee' => 'decimal:2',
            'ingredient_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'price' => 'decimal:2',
            'verified_at' => 'datetime',
            'dispensed_at' => 'datetime',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(CompoundingIngredient::class, 'compounding_preparation_id');
    }

    public function consumptions(): HasMany
    {
        return $this->hasMany(CompoundingConsumption::class, 'compounding_preparation_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
