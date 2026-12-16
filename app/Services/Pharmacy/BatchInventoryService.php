<?php

namespace App\Services\Pharmacy;

use App\Models\InventoryLedger;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Scopes\OutletScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mesin inventaris farmasi: batch/lot, FEFO, quarantine, write-off,
 * dan pemulihan stok retur. Semua perubahan stok atomik + ledger.
 *
 * Catatan desain: products.current_stock tetap integer (kompatibel POS
 * retail). Kuantitas batch disimpan decimal(15,3), namun pergerakan stok
 * yang menyentuh current_stock wajib bilangan bulat satuan dasar.
 */
class BatchInventoryService
{
    public function receiveBatch(array $data, ?int $userId = null): ProductBatch
    {
        return DB::transaction(function () use ($data, $userId) {
            $outletId = (int) ($data['outlet_id'] ?? 0);
            $productId = (int) ($data['product_id'] ?? 0);
            $batchNumber = trim((string) ($data['batch_number'] ?? ''));
            $expiry = Carbon::parse($data['expiry_date'] ?? '')->startOfDay();
            $qty = $this->positiveWhole($data['quantity'] ?? null, 'quantity');
            $unitCost = Decimal::money($data['unit_cost'] ?? 0);

            if (Decimal::cmp($unitCost, 0) < 0) {
                throw ValidationException::withMessages(['unit_cost' => 'Harga pokok tidak boleh negatif.']);
            }
            if ($batchNumber === '') {
                throw ValidationException::withMessages(['batch_number' => 'Nomor batch wajib diisi.']);
            }
            if ($expiry->lt(today())) {
                throw ValidationException::withMessages(['expiry_date' => 'Batch kedaluwarsa tidak boleh diterima.']);
            }

            $product = Product::withoutGlobalScope(OutletScope::class)
                ->where('id', $productId)->lockForUpdate()->first();
            if (! $product) {
                throw ValidationException::withMessages(['product_id' => 'Produk tidak ditemukan.']);
            }
            if ($product->outlet_id !== null && (int) $product->outlet_id !== $outletId) {
                throw ValidationException::withMessages(['product_id' => 'Produk bukan milik outlet ini.']);
            }

            $idempotencyKey = $data['idempotency_key'] ?? null;
            if ($idempotencyKey) {
                $existing = InventoryLedger::withoutGlobalScope(OutletScope::class)
                    ->where('idempotency_key', $idempotencyKey)->first();
                if ($existing && $existing->batch_id) {
                    return ProductBatch::withoutGlobalScope(OutletScope::class)->findOrFail($existing->batch_id);
                }
            }

            $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->create([
                'outlet_id' => $outletId,
                'product_id' => $productId,
                'batch_number' => $batchNumber,
                'expiry_date' => $expiry->toDateString(),
                'received_date' => isset($data['received_date'])
                    ? Carbon::parse($data['received_date'])->toDateString()
                    : today()->toDateString(),
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchase_order_item_id' => $data['purchase_order_item_id'] ?? null,
                'unit_cost' => $unitCost,
                'selling_price' => isset($data['selling_price']) ? Decimal::money($data['selling_price']) : null,
                'quantity_received' => $qty,
                'quantity_available' => $qty,
                'quantity_quarantined' => '0.000',
                'status' => ProductBatch::STATUS_ACTIVE,
                'created_by' => $userId,
            ]);

            $product->increment('current_stock', (int) $qty);
            if (Decimal::cmp($unitCost, 0) > 0) {
                $product->update(['cost_price' => $unitCost]);
            }

            StockMovement::withoutGlobalScope(OutletScope::class)->create([
                'product_id' => $productId,
                'outlet_id' => $outletId,
                'type' => 'in',
                'quantity' => (int) $qty,
                'batch_id' => $batch->id,
                'batch_number' => $batchNumber,
                'expired_date' => $expiry->toDateString(),
                'unit_cost' => $unitCost,
                'reference_type' => $data['reference_type'] ?? 'batch_receive',
                'reference_id' => $data['reference_id'] ?? $batch->id,
                'notes' => $data['notes'] ?? 'Penerimaan batch '.$batchNumber,
            ]);

            $this->writeLedger([
                'outlet_id' => $outletId,
                'product_id' => $productId,
                'batch_id' => $batch->id,
                'type' => 'receipt',
                'quantity_in' => $qty,
                'quantity_out' => '0.000',
                'balance_after' => $qty,
                'unit_cost' => $unitCost,
                'reference_type' => $data['reference_type'] ?? 'batch_receive',
                'reference_id' => $data['reference_id'] ?? $batch->id,
                'idempotency_key' => $idempotencyKey,
                'user_id' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            return $batch->fresh();
        });
    }

    /**
     * Alokasikan stok FEFO dari batch eligible (active, belum expired, qty > 0).
     * Wajib dipanggil di dalam transaksi checkout/compounding.
     *
     * @return array<int, array{batch_id:int,batch_number:string,quantity:string,unit_cost:string,total_cost:string,expiry_date:string}>
     */
    public function allocateFefo(int $productId, int $outletId, mixed $quantity, array $ref = [], ?int $userId = null): array
    {
        $required = $this->positiveWhole($quantity, 'quantity');
        $remaining = $required;

        $batches = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('product_id', $productId)
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today())
            ->where('quantity_available', '>', 0)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $allocations = [];
        foreach ($batches as $batch) {
            if (Decimal::cmp($remaining, 0) <= 0) {
                break;
            }
            // Re-cek di dalam kunci: batch bisa saja expired/quarantine saat transaksi berjalan.
            if ($batch->status !== ProductBatch::STATUS_ACTIVE || $batch->isExpired()) {
                continue;
            }
            $available = Decimal::qty($batch->quantity_available);
            if (Decimal::cmp($available, 0) <= 0) {
                continue;
            }
            $take = Decimal::cmp($available, $remaining) < 0 ? $available : $remaining;
            $newAvailable = Decimal::qty(Decimal::sub($available, $take));
            $batch->update(['quantity_available' => $newAvailable]);

            $unitCost = Decimal::money($batch->unit_cost);
            $totalCost = Decimal::money(Decimal::mul($take, $unitCost, 4));

            $allocations[] = [
                'batch_id' => (int) $batch->id,
                'batch_number' => (string) $batch->batch_number,
                'quantity' => $take,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'expiry_date' => $batch->expiry_date?->toDateString(),
            ];

            $this->writeLedger([
                'outlet_id' => $outletId,
                'product_id' => $productId,
                'batch_id' => $batch->id,
                'type' => $ref['type'] ?? 'sale',
                'quantity_in' => '0.000',
                'quantity_out' => $take,
                'balance_after' => $newAvailable,
                'unit_cost' => $unitCost,
                'reference_type' => $ref['reference_type'] ?? null,
                'reference_id' => $ref['reference_id'] ?? null,
                'idempotency_key' => isset($ref['idempotency_prefix'])
                    ? $ref['idempotency_prefix'].':batch:'.$batch->id
                    : null,
                'user_id' => $userId,
                'notes' => $ref['notes'] ?? null,
            ]);

            $remaining = Decimal::qty(Decimal::sub($remaining, $take));
        }

        if (Decimal::cmp($remaining, 0) > 0) {
            throw ValidationException::withMessages([
                'items' => 'Stok batch tersedia/eligible tidak cukup (kurang '.$remaining.' satuan dasar; batch kedaluwarsa/quarantine tidak dihitung).',
            ]);
        }

        return $allocations;
    }

    public function setStatus(ProductBatch $batch, string $status, ?string $reason, ?int $userId = null): ProductBatch
    {
        $allowed = [
            ProductBatch::STATUS_ACTIVE,
            ProductBatch::STATUS_QUARANTINED,
            ProductBatch::STATUS_RECALLED,
            ProductBatch::STATUS_EXPIRED,
            ProductBatch::STATUS_DAMAGED,
        ];
        if (! in_array($status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status batch tidak valid.']);
        }

        return DB::transaction(function () use ($batch, $status, $reason, $userId) {
            $fresh = ProductBatch::withoutGlobalScope(OutletScope::class)
                ->where('id', $batch->id)->lockForUpdate()->firstOrFail();
            if ($status === ProductBatch::STATUS_ACTIVE && $fresh->isExpired()) {
                throw ValidationException::withMessages(['status' => 'Batch kedaluwarsa tidak bisa diaktifkan kembali.']);
            }
            $old = $fresh->status;
            $fresh->update([
                'status' => $status,
                'status_reason' => $reason,
            ]);

            $this->writeLedger([
                'outlet_id' => $fresh->outlet_id,
                'product_id' => $fresh->product_id,
                'batch_id' => $fresh->id,
                'type' => 'status_change',
                'quantity_in' => '0.000',
                'quantity_out' => '0.000',
                'balance_after' => Decimal::qty($fresh->quantity_available),
                'unit_cost' => Decimal::money($fresh->unit_cost),
                'reference_type' => 'batch_status',
                'reference_id' => $fresh->id,
                'user_id' => $userId,
                'notes' => "Status batch {$old} -> {$status}".($reason ? ': '.$reason : ''),
            ]);

            return $fresh->fresh();
        });
    }

    /**
     * Sesuaikan stok batch (positif = tambah, negatif = kurangi/hapus).
     * Idempotensi lewat idempotency_key ledger unik.
     */
    public function adjustBatch(ProductBatch $batch, mixed $delta, string $type, ?string $reason, ?int $userId = null, ?string $idempotencyKey = null): ProductBatch
    {
        return DB::transaction(function () use ($batch, $delta, $type, $reason, $userId, $idempotencyKey) {
            if ($idempotencyKey) {
                $existing = InventoryLedger::withoutGlobalScope(OutletScope::class)
                    ->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return ProductBatch::withoutGlobalScope(OutletScope::class)->findOrFail($batch->id);
                }
            }
            $fresh = ProductBatch::withoutGlobalScope(OutletScope::class)
                ->where('id', $batch->id)->lockForUpdate()->firstOrFail();
            $product = Product::withoutGlobalScope(OutletScope::class)
                ->where('id', $fresh->product_id)->lockForUpdate()->firstOrFail();

            $deltaQty = Decimal::qty($delta);
            if (Decimal::cmp($deltaQty, 0) === 0) {
                throw ValidationException::withMessages(['quantity' => 'Perubahan stok tidak boleh 0.']);
            }
            if (! Decimal::isWhole($deltaQty)) {
                throw ValidationException::withMessages(['quantity' => 'Perubahan stok harus bilangan bulat satuan dasar.']);
            }
            $newAvailable = Decimal::qty(Decimal::add($fresh->quantity_available, $deltaQty));
            if (Decimal::cmp($newAvailable, 0) < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok batch tidak boleh negatif.']);
            }
            $newProductStock = (int) $product->current_stock + (int) $deltaQty;
            if ($newProductStock < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok produk tidak boleh negatif.']);
            }

            $fresh->update(['quantity_available' => $newAvailable]);
            $product->update(['current_stock' => $newProductStock]);

            $in = Decimal::cmp($deltaQty, 0) > 0;
            $abs = $in ? $deltaQty : Decimal::qty(Decimal::sub(0, $deltaQty));

            StockMovement::withoutGlobalScope(OutletScope::class)->create([
                'product_id' => $fresh->product_id,
                'outlet_id' => $fresh->outlet_id,
                'type' => $in ? 'in' : 'out',
                'quantity' => (int) $abs,
                'batch_id' => $fresh->id,
                'batch_number' => $fresh->batch_number,
                'expired_date' => $fresh->expiry_date?->toDateString(),
                'unit_cost' => Decimal::money($fresh->unit_cost),
                'reference_type' => $type,
                'reference_id' => $fresh->id,
                'notes' => $reason ?? 'Penyesuaian batch',
            ]);

            $this->writeLedger([
                'outlet_id' => $fresh->outlet_id,
                'product_id' => $fresh->product_id,
                'batch_id' => $fresh->id,
                'type' => $type,
                'quantity_in' => $in ? $abs : '0.000',
                'quantity_out' => $in ? '0.000' : $abs,
                'balance_after' => $newAvailable,
                'unit_cost' => Decimal::money($fresh->unit_cost),
                'reference_type' => $type,
                'reference_id' => $fresh->id,
                'idempotency_key' => $idempotencyKey,
                'user_id' => $userId,
                'notes' => $reason,
            ]);

            return $fresh->fresh();
        });
    }

    /**
     * Pulihkan stok retur/pembatalan ke batch asal. Jika disposition bukan
     * 'sellable' atau batch sudah expired/non-active, kuantitas masuk
     * karantina (tidak dapat dijual) — tidak pernah otomatis sellable.
     */
    public function restoreReturnQuantity(ProductBatch $batch, mixed $qty, string $disposition, array $ref = [], ?int $userId = null): array
    {
        return DB::transaction(function () use ($batch, $qty, $disposition, $ref, $userId) {
            $amount = $this->positiveWhole($qty, 'quantity');
            if (! empty($ref['idempotency_key'])) {
                $existing = InventoryLedger::withoutGlobalScope(OutletScope::class)
                    ->where('idempotency_key', $ref['idempotency_key'])->first();
                if ($existing) {
                    $freshExisting = ProductBatch::withoutGlobalScope(OutletScope::class)->findOrFail($batch->id);

                    return [
                        'batch_id' => (int) $freshExisting->id,
                        'quantity' => $amount,
                        'sellable' => $existing->type === 'return',
                        'disposition' => $existing->type === 'return' ? 'sellable' : 'quarantine',
                        'unit_cost' => Decimal::money($freshExisting->unit_cost),
                    ];
                }
            }
            $fresh = ProductBatch::withoutGlobalScope(OutletScope::class)
                ->where('id', $batch->id)->lockForUpdate()->firstOrFail();
            $product = Product::withoutGlobalScope(OutletScope::class)
                ->where('id', $fresh->product_id)->lockForUpdate()->firstOrFail();

            $sellable = $disposition === 'sellable'
                && $fresh->status === ProductBatch::STATUS_ACTIVE
                && ! $fresh->isExpired();

            if ($sellable) {
                $newAvailable = Decimal::qty(Decimal::add($fresh->quantity_available, $amount));
                $newQuarantined = Decimal::qty($fresh->quantity_quarantined);
                $ledgerType = 'return';
            } else {
                $newAvailable = Decimal::qty($fresh->quantity_available);
                $newQuarantined = Decimal::qty(Decimal::add($fresh->quantity_quarantined, $amount));
                $ledgerType = 'return_quarantine';
            }

            $fresh->update([
                'quantity_available' => $newAvailable,
                'quantity_quarantined' => $newQuarantined,
            ]);
            $product->increment('current_stock', (int) $amount);

            StockMovement::withoutGlobalScope(OutletScope::class)->create([
                'product_id' => $fresh->product_id,
                'outlet_id' => $fresh->outlet_id,
                'type' => 'in',
                'quantity' => (int) $amount,
                'batch_id' => $fresh->id,
                'batch_number' => $fresh->batch_number,
                'expired_date' => $fresh->expiry_date?->toDateString(),
                'unit_cost' => Decimal::money($fresh->unit_cost),
                'reference_type' => $ref['reference_type'] ?? 'return',
                'reference_id' => $ref['reference_id'] ?? null,
                'notes' => $ref['notes'] ?? ($sellable ? 'Retur ke batch' : 'Retur ke karantina (tidak sellable)'),
            ]);

            $this->writeLedger([
                'outlet_id' => $fresh->outlet_id,
                'product_id' => $fresh->product_id,
                'batch_id' => $fresh->id,
                'type' => $ledgerType,
                'quantity_in' => $amount,
                'quantity_out' => '0.000',
                'balance_after' => $sellable ? $newAvailable : $newQuarantined,
                'unit_cost' => Decimal::money($fresh->unit_cost),
                'reference_type' => $ref['reference_type'] ?? 'return',
                'reference_id' => $ref['reference_id'] ?? null,
                'idempotency_key' => $ref['idempotency_key'] ?? null,
                'user_id' => $userId,
                'notes' => $ref['notes'] ?? null,
            ]);

            return [
                'batch_id' => (int) $fresh->id,
                'quantity' => $amount,
                'sellable' => $sellable,
                'disposition' => $sellable ? 'sellable' : 'quarantine',
                'unit_cost' => Decimal::money($fresh->unit_cost),
            ];
        });
    }

    public function writeLedger(array $data): InventoryLedger
    {
        return InventoryLedger::withoutGlobalScope(OutletScope::class)->create($data);
    }

    public function positiveWhole(mixed $value, string $field = 'quantity'): string
    {
        $qty = Decimal::qty($value);
        if (Decimal::cmp($qty, 0) <= 0) {
            throw ValidationException::withMessages([$field => 'Kuantitas harus lebih dari 0.']);
        }
        if (! Decimal::isWhole($qty)) {
            throw ValidationException::withMessages([$field => 'Kuantitas stok satuan dasar harus bilangan bulat.']);
        }

        return $qty;
    }
}
