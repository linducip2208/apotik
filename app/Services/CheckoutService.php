<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemBatch;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\SystemSetting;
use App\Scopes\OutletScope;
use App\Services\Pharmacy\BatchInventoryService;
use App\Services\Pharmacy\Decimal;
use App\Services\Pharmacy\PharmacyUnitConverter;
use App\Services\Pharmacy\PrescriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Checkout farmasi/retail universal: harga server, FEFO batch, gate resep,
 * snapshot HPP batch, pembayaran split, idempotensi via client_uuid.
 */
class CheckoutService
{
    public function checkout(array $payload, int $userId): Order
    {
        $clientUuid = $payload['client_uuid'] ?? null;
        if (filled($clientUuid)) {
            $existing = Order::withoutGlobalScope(OutletScope::class)
                ->where('client_uuid', (string) $clientUuid)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($payload, $userId) {
            $outletId = (int) ($payload['outlet_id'] ?? 0);
            if ($outletId <= 0) {
                throw ValidationException::withMessages(['outlet_id' => 'Outlet wajib diisi.']);
            }
            if (empty($payload['items']) || ! is_array($payload['items'])) {
                throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
            }
            $paymentsInput = $payload['payments'] ?? [];
            if (! is_array($paymentsInput)) {
                throw ValidationException::withMessages(['payments' => 'Pembayaran tidak valid.']);
            }

            $useTax = (bool) ($payload['use_tax'] ?? true);
            $taxPercent = $useTax ? (float) SystemSetting::getValue('tax_percent', '0') : 0.0;

            $lines = [];
            $subtotal = 0.0;
            $discountTotal = 0.0;
            $unitConverter = app(PharmacyUnitConverter::class);

            foreach ($payload['items'] as $idx => $raw) {
                $productId = (int) ($raw['product_id'] ?? 0);
                $variantId = ! empty($raw['product_variant_id']) ? (int) $raw['product_variant_id'] : null;
                $qty = (int) ($raw['quantity'] ?? 0);
                $discPct = (float) ($raw['discount_percent'] ?? 0);
                $selectedUnitId = ! empty($raw['unit_id']) ? (int) $raw['unit_id'] : null;

                if ($productId <= 0 || $qty < 1) {
                    throw ValidationException::withMessages(["items.$idx.quantity" => 'Item tidak valid.']);
                }
                if ($discPct < 0 || $discPct > 100) {
                    throw ValidationException::withMessages(["items.$idx.discount_percent" => 'Diskon 0-100%.']);
                }

                $product = Product::withoutGlobalScope(OutletScope::class)
                    ->where('id', $productId)
                    ->where(function ($q) use ($outletId) {
                        $q->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
                    })
                    ->lockForUpdate()->first();
                if (! $product || ! $product->active) {
                    throw ValidationException::withMessages(["items.$idx.product_id" => 'Produk tidak tersedia di outlet ini.']);
                }

                if ($selectedUnitId !== null && $product->unit_id && $selectedUnitId !== (int) $product->unit_id) {
                    $converted = $unitConverter->toBase($product, $raw['quantity'], $selectedUnitId);
                    if (! Decimal::isWhole($converted['quantity'])) {
                        throw ValidationException::withMessages(["items.$idx.unit_id" => 'Hasil konversi satuan harus bilangan bulat satuan dasar.']);
                    }
                    $qty = (int) $converted['quantity'];
                }

                $variant = null;
                if ($variantId) {
                    $variant = ProductVariant::withoutGlobalScope(OutletScope::class)
                        ->where('id', $variantId)->where('product_id', $productId)->lockForUpdate()->first();
                    if (! $variant) {
                        throw ValidationException::withMessages(["items.$idx.product_variant_id" => 'Varian tidak valid.']);
                    }
                    if ((int) $variant->current_stock < $qty) {
                        throw ValidationException::withMessages(["items.$idx.quantity" => "Stok varian \"{$product->name} ({$variant->name})\" kurang (sisa {$variant->current_stock})."]);
                    }
                }

                $product->refresh();
                if ((int) $product->current_stock < $qty) {
                    throw ValidationException::withMessages(["items.$idx.quantity" => "Stok \"{$product->name}\" kurang (sisa {$product->current_stock})."]);
                }

                $unitPrice = $variant && (float) $variant->selling_price > 0
                    ? (float) $variant->selling_price
                    : (float) $product->selling_price;
                $lineSubtotal = $unitPrice * $qty;
                $lineDisc = round($lineSubtotal * $discPct / 100, 2);
                $subtotal += $lineSubtotal;
                $discountTotal += $lineDisc;

                $lines[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'product_id' => $productId,
                    'product_variant_id' => $variantId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discPct,
                    'discount_amount' => $lineDisc,
                    'subtotal' => $lineSubtotal - $lineDisc,
                    'prescription_item_id' => ! empty($raw['prescription_item_id']) ? (int) $raw['prescription_item_id'] : null,
                    'requires_prescription' => $product->requiresPrescription(),
                ];
            }

            // Validasi resep sebelum order/stok diubah.
            $rxLines = [];
            foreach ($lines as $idx => $line) {
                $rxLines[$idx] = [
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'prescription_item_id' => $line['prescription_item_id'],
                    'requires_prescription' => $line['requires_prescription'],
                ];
            }
            $prescriptionService = app(PrescriptionService::class);
            $resolvedRx = $prescriptionService->resolveForCheckout(
                ! empty($payload['prescription_id']) ? (int) $payload['prescription_id'] : null,
                $rxLines,
                $outletId,
                $userId
            );
            foreach ($lines as $idx => $line) {
                if ($line['requires_prescription'] && ! isset($resolvedRx[$idx])) {
                    throw ValidationException::withMessages([
                        "items.$idx.product_id" => 'Obat ini memerlukan resep terverifikasi apoteker.',
                    ]);
                }
            }

            $totalDiscount = min($subtotal, $discountTotal);
            $taxable = max(0, $subtotal - $totalDiscount);
            $taxAmount = round($taxable * $taxPercent / 100, 2);
            $totalAmount = round($taxable + $taxAmount, 2);

            $payments = collect($paymentsInput)->map(fn ($p) => [
                'payment_method_id' => (int) ($p['payment_method_id'] ?? 0),
                'amount' => (float) ($p['amount'] ?? 0),
            ])->values();
            foreach ($payments as $p) {
                if ($p['payment_method_id'] <= 0 || $p['amount'] < 0) {
                    throw ValidationException::withMessages(['payments' => 'Pembayaran tidak valid.']);
                }
            }
            $totalPaid = (float) $payments->sum('amount');
            $isPending = $payments->isEmpty();

            $todayCount = Order::withoutGlobalScope(OutletScope::class)
                ->where('outlet_id', $outletId)
                ->whereDate('created_at', today())
                ->lockForUpdate()->get(['id'])->count();
            $queueNumber = str_pad((string) ($todayCount + 1), 3, '0', STR_PAD_LEFT);
            $orderNumber = $this->uniqueOrderNumber();

            $order = Order::create([
                'order_number' => $orderNumber,
                'client_uuid' => $payload['client_uuid'] ?? null,
                'customer_id' => $payload['customer_id'] ?? null,
                'prescription_id' => ! empty($payload['prescription_id']) ? (int) $payload['prescription_id'] : null,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'employee_id' => $payload['employee_id'] ?? null,
                'order_type' => $payload['order_type'] ?? SystemSetting::getDefaultOrderType(),
                'queue_number' => $queueNumber,
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'deposit_amount' => 0,
                'remaining_amount' => max(0, round($totalAmount - $totalPaid, 2)),
                'is_installment' => false,
                'installment_count' => 1,
                'payment_status' => $isPending ? 'pending' : ($totalPaid >= $totalAmount ? 'paid' : 'partial'),
                'order_status' => $isPending ? ($payload['order_status'] ?? 'pending') : 'completed',
                'order_notes' => $payload['order_notes'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);

            $batchInventory = app(BatchInventoryService::class);
            foreach ($lines as $lineIdx => $line) {
                /** @var Product $product */
                $product = $line['product'];
                $variant = $line['variant'];
                $rxResolution = $resolvedRx[$lineIdx] ?? null;

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'prescription_item_id' => $rxResolution['item']->id ?? null,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'],
                    'discount_amount' => $line['discount_amount'],
                    'subtotal' => $line['subtotal'],
                    'cogs_total' => 0,
                ]);

                $hasBatches = $product->batch_tracked || ProductBatch::withoutGlobalScope(OutletScope::class)
                    ->where('outlet_id', $outletId)->where('product_id', $product->id)->exists();
                $firstBatchId = null;
                $firstUnitCost = null;
                if ($hasBatches) {
                    $allocations = $batchInventory->allocateFefo(
                        (int) $product->id,
                        $outletId,
                        $line['quantity'],
                        [
                            'type' => 'sale',
                            'reference_type' => 'order',
                            'reference_id' => $order->id,
                            'idempotency_prefix' => 'order:'.$order->id.':item:'.$orderItem->id,
                            'notes' => 'Penjualan #'.$order->order_number,
                        ],
                        $userId
                    );
                    $cogsTotal = '0.00';
                    foreach ($allocations as $alloc) {
                        OrderItemBatch::create([
                            'order_item_id' => $orderItem->id,
                            'batch_id' => $alloc['batch_id'],
                            'quantity' => $alloc['quantity'],
                            'unit_cost' => $alloc['unit_cost'],
                            'total_cost' => $alloc['total_cost'],
                        ]);
                        $cogsTotal = Decimal::add($cogsTotal, $alloc['total_cost'], 2);
                        $firstBatchId ??= $alloc['batch_id'];
                        $firstUnitCost ??= $alloc['unit_cost'];
                    }
                    $orderItem->update(['cogs_total' => Decimal::money($cogsTotal)]);
                }

                if ($variant) {
                    $variant->decrement('current_stock', $line['quantity']);
                }
                $product->decrement('current_stock', $line['quantity']);

                StockMovement::create([
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'outlet_id' => $outletId,
                    'type' => 'out',
                    'quantity' => $line['quantity'],
                    'batch_id' => $firstBatchId,
                    'unit_cost' => $firstUnitCost,
                    'reference_type' => 'order',
                    'reference_id' => $order->id,
                    'notes' => 'Penjualan #'.$order->order_number,
                ]);

                if ($rxResolution) {
                    $prescriptionService->markDispensed(
                        $rxResolution['prescription'],
                        $rxResolution['item'],
                        (int) $order->id,
                        (int) $orderItem->id,
                        (int) $line['quantity'],
                        $userId
                    );
                }
            }

            foreach ($payments as $idx => $p) {
                Payment::create([
                    'order_id' => $order->id,
                    'payment_method_id' => $p['payment_method_id'],
                    'amount' => $p['amount'],
                    'split_index' => $idx,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
            }

            return $order->fresh();
        });
    }

    public function uniqueOrderNumber(): string
    {
        $prefix = 'ORD-'.now()->format('Ymd').'-';
        do {
            $number = $prefix.strtoupper(substr(uniqid(), -6));
        } while (Order::withoutGlobalScope(OutletScope::class)->where('order_number', $number)->exists());

        return $number;
    }
}
