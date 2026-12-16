<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductBatch extends Model
{
    use HasFactory, HasOutletScope, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_QUARANTINED = 'quarantined';

    public const STATUS_RECALLED = 'recalled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_DAMAGED = 'damaged';

    public const STATUS_DEPLETED = 'depleted';

    protected $fillable = [
        'outlet_id', 'product_id', 'batch_number', 'expiry_date', 'received_date',
        'supplier_id', 'purchase_order_item_id', 'unit_cost', 'selling_price',
        'quantity_received', 'quantity_available', 'quantity_quarantined',
        'status', 'status_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'received_date' => 'date',
            'unit_cost' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'quantity_received' => 'decimal:3',
            'quantity_available' => 'decimal:3',
            'quantity_quarantined' => 'decimal:3',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(InventoryLedger::class, 'batch_id');
    }

    public function orderItemBatches(): HasMany
    {
        return $this->hasMany(OrderItemBatch::class, 'batch_id');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->lt(today());
    }

    public function isSellable(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && ! $this->isExpired()
            && (float) $this->quantity_available > 0;
    }

    public function scopeSellable($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today());
    }
}
