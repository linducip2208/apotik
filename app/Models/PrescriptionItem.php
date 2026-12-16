<?php

namespace App\Models;

use App\Services\Pharmacy\Decimal;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrescriptionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'prescription_id', 'product_id', 'medicine_name', 'strength', 'dosage',
        'frequency', 'duration', 'quantity_prescribed', 'quantity_dispensed',
        'refill_allowed', 'refill_count', 'refill_used', 'instructions',
    ];

    protected function casts(): array
    {
        return [
            'quantity_prescribed' => 'decimal:3',
            'quantity_dispensed' => 'decimal:3',
            'refill_allowed' => 'boolean',
            'refill_count' => 'integer',
            'refill_used' => 'integer',
        ];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function dispensings(): HasMany
    {
        return $this->hasMany(PrescriptionDispensing::class);
    }

    /**
     * Total kuantitas resmi yang boleh diserahkan: jumlah per lembar +
     * pengulangan (refill) bila diizinkan dokter (refill_count = jumlah ulang).
     */
    public function totalAuthorizedQuantity(): string
    {
        $refills = $this->refill_allowed ? max(0, (int) $this->refill_count) : 0;

        return Decimal::mul($this->quantity_prescribed, 1 + $refills, Decimal::QTY_SCALE);
    }

    public function remainingQuantity(): string
    {
        return Decimal::sub($this->totalAuthorizedQuantity(), $this->quantity_dispensed, Decimal::QTY_SCALE);
    }
}
