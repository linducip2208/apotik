<?php

namespace App\Services\Pharmacy;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductBatch;
use App\Models\PurchaseReceiptItem;
use App\Models\Retur;
use App\Models\ReturnItem;
use App\Models\ReturnItemBatch;
use App\Scopes\OutletScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan keuangan & intelijen farmasi berbasis batch COGS.
 */
class PharmacyFinanceService
{
    public function summary(int $outletId, string $start, string $end, float $targetProfit = 0): array
    {
        $startAt = Carbon::parse($start)->startOfDay();
        $endAt = Carbon::parse($end)->endOfDay();

        $ordersBase = fn () => Order::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('order_status', 'completed')
            ->whereBetween('created_at', [$startAt, $endAt]);

        $grossRevenue = (float) $ordersBase()->sum('total_amount');
        $discounts = (float) $ordersBase()->sum('discount_amount');
        $tax = (float) $ordersBase()->sum('tax_amount');
        $orderCount = (int) $ordersBase()->count();

        $completedReturns = Retur::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('status', 'completed')
            ->whereBetween('completed_at', [$startAt, $endAt]);
        $returnTotal = (float) (clone $completedReturns)->sum('total_amount');

        $grossCogs = $this->ordersCogs($outletId, $startAt, $endAt);
        $returnCogs = 0.0;
        foreach ((clone $completedReturns)->with('returnItems.batches', 'returnItems.product')->get() as $retur) {
            foreach ($retur->returnItems as $item) {
                $batchCost = (float) $item->batches->sum(fn ($b) => (float) $b->unit_cost * (float) $b->quantity);
                $returnCogs += $batchCost > 0 ? $batchCost : (float) ($item->product?->cost_price ?? 0) * (int) $item->quantity;
            }
        }

        $netRevenue = round($grossRevenue - $returnTotal, 2);
        $netCogs = round($grossCogs - $returnCogs, 2);
        $grossProfit = round($netRevenue - $netCogs, 2);
        $grossMargin = $netRevenue > 0 ? round($grossProfit / $netRevenue * 100, 2) : 0.0;

        $expenses = (float) Expense::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->whereBetween('expense_date', [$startAt->toDateString(), $endAt->toDateString()])
            ->sum('amount');
        $netProfit = round($grossProfit - $expenses, 2);

        $paidTotal = (float) DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.outlet_id', $outletId)
            ->where('orders.order_status', 'completed')
            ->whereBetween('orders.created_at', [$startAt, $endAt])
            ->whereIn('payments.status', ['success', 'confirmed', 'completed'])
            ->sum('payments.amount');

        $unitsSold = (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.outlet_id', $outletId)
            ->where('orders.order_status', 'completed')
            ->whereBetween('orders.created_at', [$startAt, $endAt])
            ->sum('order_items.quantity');

        $bep = $this->breakEven($expenses, $netCogs, $netRevenue, $unitsSold, $targetProfit);

        return [
            'outlet_id' => $outletId,
            'start_date' => $start,
            'end_date' => $end,
            'orders' => $orderCount,
            'gross_revenue' => round($grossRevenue, 2),
            'returns' => round($returnTotal, 2),
            'net_revenue' => $netRevenue,
            'discounts' => round($discounts, 2),
            'tax' => round($tax, 2),
            'cogs' => $netCogs,
            'gross_cogs' => round($grossCogs, 2),
            'return_cogs' => round($returnCogs, 2),
            'gross_profit' => $grossProfit,
            'gross_margin_percent' => $grossMargin,
            'operating_expenses' => round($expenses, 2),
            'net_operating_profit' => $netProfit,
            'net_profit' => $netProfit,
            'payments_received' => round($paidTotal, 2),
            'receivable_current' => round(max(0, $netRevenue - $paidTotal), 2),
            'inventory_valuation' => round($this->inventoryValuation($outletId), 2),
            'expired_inventory_loss' => round($this->expiredLoss($outletId), 2),
            'break_even' => $bep,
        ];
    }

    public function ordersCogs(int $outletId, Carbon $startAt, Carbon $endAt): float
    {
        $value = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.outlet_id', $outletId)
            ->where('orders.order_status', 'completed')
            ->whereBetween('orders.created_at', [$startAt, $endAt])
            ->selectRaw('SUM(CASE WHEN order_items.cogs_total > 0 THEN order_items.cogs_total ELSE order_items.quantity * products.cost_price END) as cogs')
            ->value('cogs');

        return round((float) ($value ?? 0), 2);
    }

    public function inventoryValuation(int $outletId): float
    {
        $active = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today())
            ->selectRaw('SUM(quantity_available * unit_cost) as v')->value('v');
        $quarantined = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('quantity_quarantined', '>', 0)
            ->selectRaw('SUM(quantity_quarantined * unit_cost) as v')->value('v');

        return (float) ($active ?? 0) + (float) ($quarantined ?? 0);
    }

    public function expiredLoss(int $outletId): float
    {
        $value = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('status', '!=', ProductBatch::STATUS_DEPLETED)
            ->where(function ($q) {
                $q->where('status', ProductBatch::STATUS_EXPIRED)
                    ->orWhereDate('expiry_date', '<', today());
            })
            ->selectRaw('SUM(quantity_available * unit_cost) as v')->value('v');

        return round((float) ($value ?? 0), 2);
    }

    /**
     * @param  int[]  $thresholds
     */
    public function nearExpiry(int $outletId, array $thresholds = [180, 90, 60, 30, 7]): array
    {
        rsort($thresholds);
        $batches = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->with(['product:id,name,sku,unit_id'])
            ->where('outlet_id', $outletId)
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->where('quantity_available', '>', 0)
            ->whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays(max($thresholds)))
            ->orderBy('expiry_date')
            ->get();

        $buckets = array_fill_keys($thresholds, []);
        $result = [];
        foreach ($batches as $batch) {
            $days = (int) today()->diffInDays($batch->expiry_date, false);
            $bucket = null;
            foreach ($thresholds as $t) {
                if ($days <= $t) {
                    $bucket = $t;
                }
            }
            $bucket ??= min($thresholds);
            $value = round((float) $batch->quantity_available * (float) $batch->unit_cost, 2);
            $bucketRow = [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'product_id' => $batch->product_id,
                'product_name' => $batch->product?->name,
                'expiry_date' => $batch->expiry_date?->toDateString(),
                'days_to_expiry' => $days,
                'quantity_available' => (float) $batch->quantity_available,
                'unit_cost' => (float) $batch->unit_cost,
                'value' => $value,
                'bucket' => $bucket,
            ];
            $buckets[$bucket][] = $bucketRow;
            $result[] = $bucketRow;
        }

        return ['thresholds' => $thresholds, 'buckets' => $buckets, 'items' => $result];
    }

    public function bestSellers(int $outletId, string $start, string $end, int $limit = 10): array
    {
        $startAt = Carbon::parse($start)->startOfDay();
        $endAt = Carbon::parse($end)->endOfDay();

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.outlet_id', $outletId)
            ->where('orders.order_status', 'completed')
            ->whereBetween('orders.created_at', [$startAt, $endAt])
            ->selectRaw('products.id, products.name, SUM(order_items.quantity) as qty_sold, SUM(order_items.subtotal) as revenue, SUM(CASE WHEN order_items.cogs_total > 0 THEN order_items.cogs_total ELSE order_items.quantity * products.cost_price END) as cogs')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('qty_sold')
            ->limit($limit)
            ->get()->map(fn ($r) => [
                'product_id' => $r->id,
                'name' => $r->name,
                'qty_sold' => (int) $r->qty_sold,
                'revenue' => round((float) $r->revenue, 2),
                'cogs' => round((float) $r->cogs, 2),
                'profit' => round((float) $r->revenue - (float) $r->cogs, 2),
            ])->all();
    }

    public function slowOrDeadStock(int $outletId, int $days = 30, bool $dead = false): array
    {
        $window = $dead ? 90 : $days;
        $since = now()->subDays($window);
        $soldIds = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.outlet_id', $outletId)
            ->where('orders.order_status', 'completed')
            ->where('orders.created_at', '>=', $since)
            ->pluck('order_items.product_id')->unique()->all();

        return ProductBatch::withoutGlobalScope(OutletScope::class)
            ->join('products', 'products.id', '=', 'product_batches.product_id')
            ->where('product_batches.outlet_id', $outletId)
            ->where('product_batches.status', ProductBatch::STATUS_ACTIVE)
            ->where('product_batches.quantity_available', '>', 0)
            ->whereNotIn('product_batches.product_id', $soldIds ?: [0])
            ->selectRaw('products.id as product_id, products.name, SUM(product_batches.quantity_available) as stock, SUM(product_batches.quantity_available * product_batches.unit_cost) as value')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('value')->get()->map(fn ($r) => [
                'product_id' => $r->product_id,
                'name' => $r->name,
                'stock' => (float) $r->stock,
                'value' => round((float) $r->value, 2),
            ])->all();
    }

    public function breakEven(float $fixedCosts, float $variableCosts, float $revenue, int $unitsSold, float $targetProfit = 0): array
    {
        $contribution = round($revenue - $variableCosts, 2);
        $ratio = $revenue > 0 ? $contribution / $revenue : 0.0;
        $bepRevenue = $ratio > 0 ? round($fixedCosts / $ratio, 2) : null;
        $avgPrice = $unitsSold > 0 ? $revenue / $unitsSold : 0.0;
        $bepUnits = ($bepRevenue !== null && $avgPrice > 0) ? round($bepRevenue / $avgPrice, 2) : null;
        $targetRevenue = ($ratio > 0) ? round(($fixedCosts + $targetProfit) / $ratio, 2) : null;

        return [
            'fixed_costs' => round($fixedCosts, 2),
            'variable_costs' => round($variableCosts, 2),
            'revenue' => round($revenue, 2),
            'contribution_margin' => $contribution,
            'contribution_margin_ratio' => round($ratio, 4),
            'break_even_revenue' => $bepRevenue,
            'break_even_units' => $bepUnits,
            'target_profit' => round($targetProfit, 2),
            'target_revenue' => $targetRevenue,
        ];
    }

    public function branchComparison(array $outletIds, string $start, string $end): array
    {
        return collect($outletIds)->map(fn ($id) => $this->summary((int) $id, $start, $end))->all();
    }

    /**
     * Profitabilitas per obat dan per kategori (basis baris penjualan
     * order completed: subtotal baris neto setelah diskon baris, HPP batch;
     * belum mengalokasikan diskon header/voucher/retur — gunakan summary()
     * untuk laba neto konsolidasi).
     */
    public function profitability(int $outletId, string $start, string $end): array
    {
        $startAt = Carbon::parse($start)->startOfDay();
        $endAt = Carbon::parse($end)->endOfDay();

        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.outlet_id', $outletId)
            ->where('orders.order_status', 'completed')
            ->whereBetween('orders.created_at', [$startAt, $endAt])
            ->groupBy('categories.id', 'categories.name', 'products.id', 'products.name')
            ->selectRaw('categories.id as category_id, categories.name as category_name, products.id as product_id, products.name as product_name, SUM(order_items.quantity) as qty_sold, SUM(order_items.subtotal) as revenue, SUM(CASE WHEN order_items.cogs_total > 0 THEN order_items.cogs_total ELSE order_items.quantity * products.cost_price END) as cogs')
            ->get();

        $byMedicine = $rows->map(function ($r) {
            $revenue = round((float) $r->revenue, 2);
            $cogs = round((float) $r->cogs, 2);
            $profit = round($revenue - $cogs, 2);

            return [
                'product_id' => (int) $r->product_id,
                'product_name' => $r->product_name,
                'category_id' => $r->category_id !== null ? (int) $r->category_id : null,
                'category_name' => $r->category_name ?? 'Tanpa Kategori',
                'qty_sold' => (float) $r->qty_sold,
                'revenue' => $revenue,
                'cogs' => $cogs,
                'profit' => $profit,
                'margin_percent' => $revenue > 0 ? round($profit / $revenue * 100, 2) : 0.0,
            ];
        })->sortByDesc('profit')->values()->all();

        $byCategory = collect($byMedicine)
            ->groupBy(fn ($r) => $r['category_id'] ?? 0)
            ->map(function ($items) {
                $first = $items->first();
                $revenue = round($items->sum('revenue'), 2);
                $cogs = round($items->sum('cogs'), 2);
                $profit = round($revenue - $cogs, 2);

                return [
                    'category_id' => $first['category_id'],
                    'category_name' => $first['category_name'],
                    'qty_sold' => round($items->sum('qty_sold'), 3),
                    'revenue' => $revenue,
                    'cogs' => $cogs,
                    'profit' => $profit,
                    'margin_percent' => $revenue > 0 ? round($profit / $revenue * 100, 2) : 0.0,
                ];
            })
            ->sortByDesc('profit')->values()->all();

        return ['by_medicine' => $byMedicine, 'by_category' => $byCategory];
    }
}
