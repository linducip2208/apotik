<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompoundingIngredient extends Model
{
    use HasFactory;

    protected $fillable = [
        'compounding_preparation_id', 'product_id', 'unit_id', 'quantity',
        'base_quantity', 'unit_cost', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'base_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function preparation(): BelongsTo
    {
        return $this->belongsTo(CompoundingPreparation::class, 'compounding_preparation_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
