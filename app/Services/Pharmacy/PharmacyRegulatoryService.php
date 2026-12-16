<?php

namespace App\Services\Pharmacy;

use App\Models\OrderItemBatch;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Scopes\OutletScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan kepatuhan obat terkontrol (narkotika, psikotropika, prekursor):
 * rekap penerimaan berbatch, penyerahan resep (dispensing) beserta batch,
 * dan sisa stok. Bukan pelaporan resmi ke regulator; data siap diekspor.
 */
class PharmacyRegulatoryService
{
    public const CLASSES = ['narkotika', 'psikotropika', 'prekursor'];

    public function controlledReport(int $outletId, string $start, string $end, array $classes = self::CLASSES): array
    {
        $classes = array_values(array_intersect($classes, self::CLASSES)) ?: self::CLASSES;
        $startDate = Carbon::parse($start)->toDateString();
        $endDate = Carbon::parse($end)->toDateString();
        $startAt = Carbon::parse($start)->startOfDay();
        $endAt = Carbon::parse($end)->endOfDay();

        $purchases = DB::table('purchase_receipt_items as pri')
            ->join('purchase_receipts as pr', 'pr.id', '=', 'pri.purchase_receipt_id')
            ->join('product_batches as pb', 'pb.id', '=', 'pri.batch_id')
            ->join('products as p', 'p.id', '=', 'pri.product_id')
            ->leftJoin('purchase_orders as po', 'po.id', '=', 'pr.purchase_order_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'po.supplier_id')
            ->where('pr.outlet_id', $outletId)
            ->whereDate('pr.received_date', '>=', $startDate)
            ->whereDate('pr.received_date', '<=', $endDate)
            ->whereIn('p.prescription_class', $classes)
            ->orderBy('pr.received_date')->orderBy('pri.id')
            ->get([
                'pri.id', 'pr.receipt_number', 'pr.received_date', 'pb.batch_number',
                'pb.expiry_date', 'pri.quantity', 'pri.unit_price', 'p.id as product_id',
                'p.name as product_name', 'p.prescription_class',
                DB::raw("COALESCE(s.name, '') as supplier_name"),
            ])->map(fn ($r) => [
                'receipt_number' => $r->receipt_number,
                'received_date' => (string) $r->received_date,
                'supplier_name' => $r->supplier_name,
                'product_id' => (int) $r->product_id,
                'product_name' => $r->product_name,
                'prescription_class' => $r->prescription_class,
                'batch_number' => $r->batch_number,
                'expiry_date' => (string) $r->expiry_date,
                'quantity' => (float) $r->quantity,
                'unit_price' => (float) $r->unit_price,
                'total' => round((float) $r->quantity * (float) $r->unit_price, 2),
            ])->all();

        $dispensingsRaw = DB::table('prescription_dispensings as pd')
            ->join('prescription_items as pi', 'pi.id', '=', 'pd.prescription_item_id')
            ->join('prescriptions as rx', 'rx.id', '=', 'pd.prescription_id')
            ->join('products as p', 'p.id', '=', 'pi.product_id')
            ->where('rx.outlet_id', $outletId)
            ->whereBetween('pd.dispensed_at', [$startAt, $endAt])
            ->whereIn('p.prescription_class', $classes)
            ->orderBy('pd.dispensed_at')->orderBy('pd.id')
            ->get([
                'pd.id', 'pd.order_id', 'pd.order_item_id', 'pd.quantity', 'pd.dispensed_at',
                'rx.prescription_number', 'rx.patient_name', 'rx.practitioner_name',
                'p.id as product_id', 'p.name as product_name', 'p.prescription_class',
                'pi.medicine_name', 'pi.strength',
            ]);

        $orderItemIds = $dispensingsRaw->pluck('order_item_id')->filter()->unique()->all();
        $allocByOrderItem = [];
        if ($orderItemIds) {
            $allocRows = OrderItemBatch::query()
                ->whereIn('order_item_id', $orderItemIds)
                ->with('batch:id,batch_number,expiry_date')
                ->get();
            foreach ($allocRows as $alloc) {
                $allocByOrderItem[$alloc->order_item_id][] = [
                    'batch_number' => $alloc->batch?->batch_number,
                    'expiry_date' => $alloc->batch?->expiry_date?->toDateString(),
                    'quantity' => (float) $alloc->quantity,
                    'unit_cost' => (float) $alloc->unit_cost,
                ];
            }
        }

        $dispensings = $dispensingsRaw->map(function ($r) use ($allocByOrderItem) {
            $batches = $allocByOrderItem[$r->order_item_id] ?? [];

            return [
                'dispensing_id' => (int) $r->id,
                'dispensed_at' => (string) $r->dispensed_at,
                'prescription_number' => $r->prescription_number,
                'patient_name' => $r->patient_name,
                'practitioner_name' => $r->practitioner_name,
                'product_id' => (int) $r->product_id,
                'product_name' => $r->product_name,
                'prescription_class' => $r->prescription_class,
                'medicine_name' => $r->medicine_name,
                'strength' => $r->strength,
                'quantity' => (float) $r->quantity,
                'order_id' => $r->order_id ? (int) $r->order_id : null,
                'batches' => $batches,
                'batch_numbers' => implode(', ', array_filter(array_column($batches, 'batch_number'))),
            ];
        })->all();

        $products = Product::withoutGlobalScope(OutletScope::class)
            ->whereIn('prescription_class', $classes)
            ->where(function ($q) use ($outletId) {
                $q->where('outlet_id', $outletId)->orWhereNull('outlet_id');
            })
            ->orderBy('name')->get(['id', 'name', 'prescription_class']);

        $purchasedByProduct = collect($purchases)->groupBy('product_id')->map(fn ($rows) => $rows->sum('quantity'));
        $dispensedByProduct = collect($dispensings)->groupBy('product_id')->map(fn ($rows) => $rows->sum('quantity'));
        $batchStocks = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->whereIn('product_id', $products->pluck('id'))
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->selectRaw('product_id, SUM(quantity_available) as available, SUM(quantity_quarantined) as quarantined')
            ->groupBy('product_id')->get()->keyBy('product_id');

        $summary = $products->map(function (Product $p) use ($purchasedByProduct, $dispensedByProduct, $batchStocks, $purchases, $dispensings) {
            $stock = $batchStocks[$p->id] ?? null;
            $hasMovement = collect($purchases)->contains('product_id', $p->id)
                || collect($dispensings)->contains('product_id', $p->id);

            return [
                'product_id' => $p->id,
                'product_name' => $p->name,
                'prescription_class' => $p->prescription_class,
                'purchased_quantity' => (float) ($purchasedByProduct[$p->id] ?? 0),
                'dispensed_quantity' => (float) ($dispensedByProduct[$p->id] ?? 0),
                'available_stock' => (float) ($stock->available ?? 0),
                'quarantined_stock' => (float) ($stock->quarantined ?? 0),
            ];
        })->filter(fn ($row) => $row['purchased_quantity'] > 0 || $row['dispensed_quantity'] > 0
            || $row['available_stock'] > 0 || $row['quarantined_stock'] > 0)->values()->all();

        return [
            'outlet_id' => $outletId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'classes' => $classes,
            'purchases' => $purchases,
            'dispensing' => $dispensings,
            'summary' => $summary,
            'totals' => [
                'purchase_quantity' => array_sum(array_column($purchases, 'quantity')),
                'purchase_value' => round(array_sum(array_column($purchases, 'total')), 2),
                'dispensing_quantity' => array_sum(array_column($dispensings, 'quantity')),
            ],
        ];
    }
}
