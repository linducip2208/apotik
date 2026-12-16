<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Auditable;
use App\Traits\HasOutletScope;

class StockMovement extends Model
{
    use Auditable, HasFactory, HasOutletScope, SoftDeletes;

    protected $fillable = [
        'product_id', 'product_variant_id', 'outlet_id',
        'type', 'quantity', 'reference_type', 'reference_id', 'notes',
        'batch_number', 'expired_date', 'batch_id', 'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'product_variant_id' => 'integer',
            'outlet_id' => 'integer',
            'reference_id' => 'integer',
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
