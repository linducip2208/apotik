<?php

namespace App\Services\Pharmacy;

use App\Models\InventoryLedger;
use App\Models\ProductBatch;
use App\Scopes\OutletScope;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transfer batch antar outlet/warehouse. Quantity batch berpindah,
 * total stok fisik produk (current_stock) tidak berubah.
 */
class PharmacyBatchTransferService
{
    public function __construct(private BatchInventoryService $inventory) {}

    public function moveItem(StockTransfer $transfer, StockTransferItem $item, ?int $userId = null): void
    {
        if (! $item->batch_id) {
            return;
        }

        DB::transaction(function () use ($transfer, $item, $userId) {
            $source = ProductBatch::withoutGlobalScope(OutletScope::class)
                ->where('id', $item->batch_id)->lockForUpdate()->first();
            if (! $source || (int) $source->outlet_id !== (int) $transfer->from_outlet_id
                || (int) $source->product_id !== (int) $item->product_id) {
                throw ValidationException::withMessages([
                    'items' => 'Batch transfer tidak valid untuk produk/outlet asal.',
                ]);
            }
            if ($source->status !== ProductBatch::STATUS_ACTIVE || $source->isExpired()) {
                throw ValidationException::withMessages([
                    'items' => 'Batch transfer harus aktif dan belum kedaluwarsa.',
                ]);
            }
            $qty = Decimal::qty($item->quantity);
            if (Decimal::cmp($source->quantity_available, $qty) < 0) {
                throw ValidationException::withMessages([
                    'items' => 'Stok batch asal tidak cukup untuk transfer (tersedia '.$source->quantity_available.').',
                ]);
            }

            $sourceAfter = Decimal::qty(Decimal::sub($source->quantity_available, $qty));
            $source->update(['quantity_available' => $sourceAfter]);

            $this->ledger($transfer, $source, 'transfer_out', '0.000', $qty, $sourceAfter, $userId, 'Keluar transfer #'.$transfer->transfer_number, (int) $item->id);

            $destination = ProductBatch::withoutGlobalScope(OutletScope::class)
                ->where('outlet_id', $transfer->to_outlet_id)
                ->where('product_id', $source->product_id)
                ->where('batch_number', $source->batch_number)
                ->whereDate('expiry_date', $source->expiry_date)
                ->lockForUpdate()->first();

            if ($destination) {
                $destAfter = Decimal::qty(Decimal::add($destination->quantity_available, $qty));
                $destination->update([
                    'quantity_available' => $destAfter,
                    'quantity_received' => Decimal::qty(Decimal::add($destination->quantity_received, $qty)),
                ]);
            } else {
                $destination = ProductBatch::withoutGlobalScope(OutletScope::class)->create([
                    'outlet_id' => $transfer->to_outlet_id,
                    'product_id' => $source->product_id,
                    'batch_number' => $source->batch_number,
                    'expiry_date' => $source->expiry_date,
                    'received_date' => today()->toDateString(),
                    'supplier_id' => $source->supplier_id,
                    'unit_cost' => $source->unit_cost,
                    'selling_price' => $source->selling_price,
                    'quantity_received' => $qty,
                    'quantity_available' => $qty,
                    'quantity_quarantined' => '0.000',
                    'status' => ProductBatch::STATUS_ACTIVE,
                    'created_by' => $userId,
                ]);
                $destAfter = $qty;
            }

            $this->ledger($transfer, $destination, 'transfer_in', $qty, '0.000', $destAfter, $userId, 'Masuk transfer #'.$transfer->transfer_number, (int) $item->id);
        });
    }

    private function ledger(StockTransfer $transfer, ProductBatch $batch, string $type, string $in, string $out, string $balance, ?int $userId, string $notes, int $itemId = 0): void
    {
        $key = 'transfer:'.$transfer->id.':item:'.$itemId.':batch:'.$batch->id.':'.$type;

        $this->inventory->writeLedger([
            'outlet_id' => $batch->outlet_id,
            'product_id' => $batch->product_id,
            'batch_id' => $batch->id,
            'type' => $type,
            'quantity_in' => $in,
            'quantity_out' => $out,
            'balance_after' => $balance,
            'unit_cost' => Decimal::money($batch->unit_cost),
            'reference_type' => 'stock_transfer',
            'reference_id' => $transfer->id,
            'idempotency_key' => $key,
            'user_id' => $userId,
            'notes' => $notes,
        ]);
    }
}
