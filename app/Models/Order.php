<?php

namespace App\Models;

use App\Events\OrderCreated;
use App\Services\JournalService;
use App\Services\Pharmacy\BatchInventoryService;
use App\Traits\Auditable;
use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use Auditable, HasFactory, HasOutletScope, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Order $order) {
            if ($order->isDirty('order_status') && $order->order_status === 'completed') {
                $user = $order->user;
                if ($user && $user->commission_percent > 0) {
                    $order->commission_amount = $order->total_amount * $user->commission_percent / 100;
                }
            }
            if ($order->isDirty('order_status') && $order->order_status === 'cancelled') {
                $order->commission_amount = 0;
            }
        });

        static::created(function (Order $order) {
            OrderCreated::dispatch($order);
            if ($order->order_status === 'completed') {
                JournalService::postOrderRevenue($order);
            }
        });

        static::updated(function (Order $order) {
            if ($order->wasChanged('order_status') && $order->order_status === 'completed') {
                JournalService::postOrderRevenue($order);
            }
            if ($order->wasChanged('order_status') && $order->order_status === 'cancelled') {
                static::reverseOrderCancel($order);
            }
        });
    }

    protected static function reverseOrderCancel(Order $order): void
    {
        $order->loadMissing('orderItems.product', 'orderItems.productVariant', 'payments');
        $batchInventory = app(BatchInventoryService::class);
        foreach ($order->orderItems as $item) {
            if ($item->product_variant_id) {
                ProductVariant::find($item->product_variant_id)?->increment('current_stock', $item->quantity);
            }
            $allocations = OrderItemBatch::where('order_item_id', $item->id)->get();
            if ($allocations->isNotEmpty()) {
                foreach ($allocations as $alloc) {
                    $batch = ProductBatch::withoutGlobalScope(\App\Scopes\OutletScope::class)
                        ->where('id', $alloc->batch_id)->first();
                    if (! $batch) {
                        continue;
                    }
                    $batchInventory->restoreReturnQuantity(
                        $batch,
                        $alloc->quantity,
                        'sellable',
                        [
                            'reference_type' => 'order_cancel',
                            'reference_id' => $order->id,
                            'idempotency_key' => 'order_cancel:'.$order->id.':oib:'.$alloc->id,
                            'notes' => 'Pembatalan order #'.$order->order_number,
                        ],
                        $order->user_id
                    );
                }
            } else {
                Product::find($item->product_id)?->increment('current_stock', $item->quantity);
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id ?? null,
                    'outlet_id' => $order->outlet_id,
                    'type' => 'in',
                    'quantity' => $item->quantity,
                    'reference_type' => 'order_cancel',
                    'reference_id' => $order->id,
                    'notes' => 'Pembatalan order #'.$order->order_number,
                ]);
            }
        }

        foreach ($order->payments as $payment) {
            if (in_array($payment->status, ['success', 'confirmed', 'completed'], true)) {
                JournalService::reversePaymentReceived($payment);
                $payment->update(['status' => 'refunded']);
            }
        }

        JournalService::reverseOrderRevenue($order);
        $order->updateQuietly(['payment_status' => 'refunded', 'remaining_amount' => 0]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('order_status', 'completed');
    }

    public function scopeExcludeCancelled($query)
    {
        return $query->where('order_status', '!=', 'cancelled');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('order_status', ['pending', 'processing', 'completed']);
    }

    protected $fillable = [
        'order_number', 'client_uuid', 'parent_order_id', 'customer_id', 'prescription_id', 'outlet_id', 'user_id',
        'subtotal', 'discount_amount', 'tax_amount', 'total_amount',
        'commission_amount', 'currency', 'exchange_rate', 'payment_status', 'order_status', 'notes',
        'order_type', 'queue_number', 'deposit_amount', 'remaining_amount',
        'is_installment', 'installment_period', 'installment_count',
        'employee_id', 'order_notes',
    ];

    protected function casts(): array
    {
        return [
            'parent_order_id' => 'integer',
            'customer_id' => 'integer',
            'outlet_id' => 'integer',
            'user_id' => 'integer',
            'employee_id' => 'integer',
            'is_installment' => 'boolean',
            'installment_count' => 'integer',
            'deposit_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Order::class, 'parent_order_id');
    }
}
