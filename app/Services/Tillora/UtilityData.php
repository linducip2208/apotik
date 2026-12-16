<?php

namespace App\Services\Tillora;

use App\Models\PurchaseRequisition;
use App\Models\StockTransfer;
use App\Models\UnitConversion;
use Illuminate\Http\Request;

/** Data halaman utilitas yang masih dipakai operasional apotek. */
class UtilityData
{
    public static function purchaseRequisitions(Request $r): array
    {
        $requisitions = PurchaseRequisition::with(['items.product', 'outlet', 'requester', 'approver'])
            ->latest()->take(100)->get();
        $statusSummary = PurchaseRequisition::query()
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->toArray();
        $totalItems = 0;
        $totalQty = 0;
        foreach ($requisitions as $pr) {
            $totalItems += $pr->items->count();
            $parts = [];
            $i = 0;
            foreach ($pr->items as $it) {
                $totalQty += (int) ($it->quantity ?? 0);
                if ($i < 3) {
                    $parts[] = (($it->product->name ?? null) ?: 'Item').' x '.$it->quantity;
                }
                $i++;
            }
            $pr->item_summary = implode(', ', $parts);
        }
        $totalPr = $requisitions->count();
        $chartLabels = array_map('strval', array_keys($statusSummary));
        $chartValues = array_map('intval', array_values($statusSummary));

        return compact('requisitions', 'statusSummary', 'totalPr', 'totalItems', 'totalQty', 'chartLabels', 'chartValues');
    }

    public static function stockTransfers(Request $r): array
    {
        $transfers = StockTransfer::with(['fromOutlet', 'toOutlet', 'user', 'stockTransferItems'])
            ->latest()->take(100)->get();
        $pending = $transfers->where('status', 'draft')->count();
        $inTransit = $transfers->where('status', 'sent')->count();
        $completed = $transfers->where('status', 'received')->count();

        return compact('transfers', 'pending', 'inTransit', 'completed');
    }

    public static function unitConversions(Request $r): array
    {
        $conversions = UnitConversion::with(['fromUnit', 'toUnit', 'product'])->orderBy('id')->get();

        return ['conversions' => $conversions, 'totalCount' => $conversions->count()];
    }
}
