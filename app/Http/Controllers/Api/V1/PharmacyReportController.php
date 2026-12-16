<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\ProductBatch;
use App\Services\Pharmacy\PharmacyFinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyReportController extends Controller
{
    use ShopApi;

    public function __construct(private PharmacyFinanceService $finance) {}

    private function period(Request $request): array
    {
        $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'target_profit' => 'nullable|numeric|min:0|max:1000000000000',
        ]);
        $start = $request->input('start_date', now()->startOfMonth()->toDateString());
        $end = $request->input('end_date', now()->toDateString());
        if (\Carbon\Carbon::parse($start)->diffInDays(\Carbon\Carbon::parse($end)) > 366) {
            abort(422, 'Rentang tanggal maksimal 366 hari.');
        }
        $ids = $this->outletIds($request);
        if ($request->filled('outlet_id')) {
            $oid = (int) $request->outlet_id;
            if (! in_array($oid, $ids, true)) {
                abort(403, 'Akses ditolak untuk outlet ini.');
            }
            $ids = [$oid];
        }

        return [$ids, $start, $end, (float) ($request->target_profit ?? 0)];
    }

    public function dashboard(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids, $start, $end] = $this->period($request);
        $outletId = $ids[0] ?? 0;
        $summary = $this->finance->summary($outletId, $start, $end);
        $near = $this->finance->nearExpiry($outletId, \App\Models\SystemSetting::pharmacyExpiryThresholds($outletId));
        $batches = ProductBatch::withoutGlobalScope(\App\Scopes\OutletScope::class)
            ->whereIn('outlet_id', $ids);

        return response()->json(['data' => [
            'outlet_ids' => $ids,
            'summary' => $summary,
            'batch_counts' => [
                'active' => (clone $batches)->where('status', ProductBatch::STATUS_ACTIVE)->count(),
                'quarantined' => (clone $batches)->where('status', ProductBatch::STATUS_QUARANTINED)->count(),
                'expired' => (clone $batches)->where('status', ProductBatch::STATUS_EXPIRED)->count(),
            ],
            'near_expiry' => $near,
            'best_sellers' => $this->finance->bestSellers($outletId, $start, $end, 5),
        ]]);
    }

    public function finance(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids, $start, $end, $target] = $this->period($request);

        return response()->json(['data' => collect($ids)->map(fn ($id) => $this->finance->summary((int) $id, $start, $end, $target))->all()]);
    }

    public function inventory(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids] = $this->period($request);

        return response()->json(['data' => collect($ids)->map(fn ($id) => [
            'outlet_id' => (int) $id,
            'inventory_valuation' => $this->finance->inventoryValuation((int) $id),
            'expired_inventory_loss' => $this->finance->expiredLoss((int) $id),
            'slow_moving_30d' => $this->finance->slowOrDeadStock((int) $id, 30, false),
            'dead_stock_90d' => $this->finance->slowOrDeadStock((int) $id, 90, true),
        ])->all()]);
    }

    public function expiry(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids] = $this->period($request);

        return response()->json(['data' => collect($ids)->map(fn ($id) => [
            'outlet_id' => (int) $id,
        ] + $this->finance->nearExpiry((int) $id, \App\Models\SystemSetting::pharmacyExpiryThresholds((int) $id)))->all()]);
    }

    public function bestSellers(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids, $start, $end] = $this->period($request);

        return response()->json(['data' => collect($ids)->map(fn ($id) => [
            'outlet_id' => (int) $id,
            'items' => $this->finance->bestSellers((int) $id, $start, $end, 20),
        ])->all()]);
    }

    public function breakEven(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids, $start, $end, $target] = $this->period($request);

        return response()->json(['data' => collect($ids)->map(function ($id) use ($start, $end, $target) {
            $s = $this->finance->summary((int) $id, $start, $end, $target);

            return ['outlet_id' => (int) $id] + $s['break_even'] + [
                'actual_net_revenue' => $s['net_revenue'],
                'actual_vs_target_revenue' => ($s['break_even']['target_revenue'] ?? null) !== null
                    ? round($s['net_revenue'] - $s['break_even']['target_revenue'], 2)
                    : null,
            ];
        })->all()]);
    }

    public function controlled(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        $request->validate(['classes' => 'nullable|string|max:100']);
        [$ids, $start, $end] = $this->period($request);
        $classes = $request->filled('classes')
            ? array_map('trim', explode(',', (string) $request->classes))
            : \App\Services\Pharmacy\PharmacyRegulatoryService::CLASSES;
        $service = app(\App\Services\Pharmacy\PharmacyRegulatoryService::class);

        return response()->json(['data' => collect($ids)->map(fn ($id) => $service->controlledReport((int) $id, $start, $end, $classes))->all()]);
    }

    public function profitability(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids, $start, $end] = $this->period($request);

        return response()->json(['data' => collect($ids)->map(fn ($id) => [
            'outlet_id' => (int) $id,
        ] + $this->finance->profitability((int) $id, $start, $end))->all()]);
    }

    public function branches(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        [$ids, $start, $end] = $this->period($request);

        return response()->json(['data' => $this->finance->branchComparison($ids, $start, $end)]);
    }
}
