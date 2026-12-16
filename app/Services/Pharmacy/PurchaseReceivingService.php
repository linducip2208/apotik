<?php

namespace App\Services\Pharmacy;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Scopes\OutletScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReceivingService
{
    public function __construct(private BatchInventoryService $inventory) {}

    /**
     * Terima barang PO secara parsial/penuh, buat batch, update stok + ledger.
     * Idempoten lewat idempotency_key pada purchase_receipts.
     */
    public function receive(PurchaseOrder $order, array $data, int $userId): PurchaseReceipt
    {
        return DB::transaction(function () use ($order, $data, $userId) {
            $po = PurchaseOrder::withoutGlobalScope(OutletScope::class)
                ->where('id', $order->id)->lockForUpdate()->firstOrFail();

            $key = $data['idempotency_key'] ?? null;
            if ($key) {
                $existing = PurchaseReceipt::withoutGlobalScope(OutletScope::class)
                    ->where('idempotency_key', $key)->first();
                if ($existing) {
                    if ((int) $existing->purchase_order_id !== (int) $po->id) {
                        throw ValidationException::withMessages(['idempotency_key' => 'Idempotency key sudah dipakai PO lain.']);
                    }

                    return $existing->load('items');
                }
            }

            if ($po->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'PO yang dibatalkan tidak dapat diterima.']);
            }
            if (! in_array($po->status, ['ordered', 'partially_received'], true)) {
                throw ValidationException::withMessages(['status' => 'PO harus berstatus ordered/partially_received untuk penerimaan barang.']);
            }

            $lines = $data['items'] ?? [];
            if (! is_array($lines) || count($lines) === 0) {
                throw ValidationException::withMessages(['items' => 'Minimal 1 baris penerimaan.']);
            }

            $poItems = PurchaseOrderItem::where('purchase_order_id', $po->id)->get()->keyBy('id');
            $receivedSoFar = PurchaseReceiptItem::query()
                ->join('purchase_receipts', 'purchase_receipts.id', '=', 'purchase_receipt_items.purchase_receipt_id')
                ->where('purchase_receipts.purchase_order_id', $po->id)
                ->selectRaw('purchase_receipt_items.purchase_order_item_id, SUM(purchase_receipt_items.quantity) as qty')
                ->groupBy('purchase_receipt_items.purchase_order_item_id')
                ->pluck('qty', 'purchase_order_item_id');

            $requested = [];
            foreach ($lines as $idx => $line) {
                $item = $poItems->get((int) ($line['purchase_order_item_id'] ?? 0));
                if (! $item) {
                    throw ValidationException::withMessages(["items.$idx.purchase_order_item_id" => 'Item PO tidak valid.']);
                }
                $poiId = (int) $item->id;
                $requested[$poiId] = Decimal::add($requested[$poiId] ?? 0, Decimal::qty($line['quantity'] ?? 0), Decimal::QTY_SCALE);
                $qty = $this->inventory->positiveWhole($line['quantity'] ?? 0, "items.$idx.quantity");
                $max = Decimal::sub($item->quantity, $receivedSoFar[$poiId] ?? 0, Decimal::QTY_SCALE);
                if (Decimal::cmp($requested[$poiId], $max) > 0) {
                    throw ValidationException::withMessages([
                        "items.$idx.quantity" => "Jumlah diterima melebihi sisa PO (sisa {$max}).",
                    ]);
                }
                if (empty($line['batch_number']) || empty($line['expiry_date'])) {
                    throw ValidationException::withMessages([
                        "items.$idx.batch_number" => 'Nomor batch dan tanggal kedaluwarsa wajib diisi.',
                    ]);
                }
            }

            $receipt = PurchaseReceipt::withoutGlobalScope(OutletScope::class)->create([
                'receipt_number' => PurchaseReceipt::generateNumber(),
                'purchase_order_id' => $po->id,
                'outlet_id' => $po->outlet_id,
                'user_id' => $userId,
                'received_date' => $data['received_date'] ?? today()->toDateString(),
                'idempotency_key' => $key,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $item = $poItems->get((int) $line['purchase_order_item_id']);
                $qty = Decimal::qty($line['quantity']);
                $unitPrice = Decimal::money($line['unit_cost'] ?? $item->unit_price);

                $batch = $this->inventory->receiveBatch([
                    'outlet_id' => $po->outlet_id,
                    'product_id' => $item->product_id,
                    'batch_number' => $line['batch_number'],
                    'expiry_date' => $line['expiry_date'],
                    'unit_cost' => $unitPrice,
                    'selling_price' => $line['selling_price'] ?? null,
                    'quantity' => $qty,
                    'supplier_id' => $po->supplier_id,
                    'purchase_order_item_id' => $item->id,
                    'reference_type' => 'purchase_receipt',
                    'reference_id' => $receipt->id,
                    'idempotency_key' => 'grn:'.$receipt->id.':poi:'.$item->id,
                    'notes' => 'Penerimaan PO '.$po->po_number.' batch '.$line['batch_number'],
                ], $userId);

                PurchaseReceiptItem::create([
                    'purchase_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'batch_id' => $batch->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                ]);

                Product::withoutGlobalScope(OutletScope::class)
                    ->where('id', $item->product_id)
                    ->update(['cost_price' => $unitPrice]);
            }

            $allReceived = true;
            foreach ($poItems as $item) {
                $total = Decimal::add(
                    $receivedSoFar[$item->id] ?? 0,
                    collect($lines)->filter(fn ($l) => (int) $l['purchase_order_item_id'] === (int) $item->id)
                        ->reduce(fn ($carry, $l) => Decimal::add($carry, Decimal::qty($l['quantity']), Decimal::QTY_SCALE), '0.000'),
                    Decimal::QTY_SCALE
                );
                if (Decimal::cmp($total, $item->quantity) < 0) {
                    $allReceived = false;
                    break;
                }
            }

            $po->update(['status' => $allReceived ? 'received' : 'partially_received']);

            return $receipt->load('items');
        });
    }
}
