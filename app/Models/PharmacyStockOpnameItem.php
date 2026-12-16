<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyStockOpnameItem extends Model
{
    protected $fillable = [
        'opname_id', 'product_id', 'batch_id', 'system_qty', 'actual_qty', 'difference', 'notes',
    ];

    protected function casts(): array
    {
        return ['system_qty' => 'decimal:3', 'actual_qty' => 'decimal:3', 'difference' => 'decimal:3'];
    }

    public function opname(): BelongsTo
    {
        return $this->belongsTo(PharmacyStockOpname::class, 'opname_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }
}
