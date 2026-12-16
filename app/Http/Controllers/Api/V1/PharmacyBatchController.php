<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\ProductBatch;
use App\Models\SystemSetting;
use App\Scopes\OutletScope;
use App\Services\Pharmacy\BatchInventoryService;
use App\Services\Pharmacy\PharmacyFinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyBatchController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'product_id' => 'nullable|integer|exists:products,id',
            'status' => 'nullable|string|max:30',
            'expiring_days' => 'nullable|integer|min:0|max:3650',
            'search' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->with(['product:id,name,sku,unit_id', 'outlet:id,name'])
            ->whereIn('outlet_id', $this->outletIds($request))
            ->latest('expiry_date');

        if ($request->filled('outlet_id')) {
            if (! in_array((int) $request->outlet_id, $this->outletIds($request), true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $query->where('outlet_id', (int) $request->outlet_id);
        }
        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->product_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('expiring_days')) {
            $query->whereDate('expiry_date', '>=', today())
                ->whereDate('expiry_date', '<=', today()->addDays((int) $request->expiring_days));
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('batch_number', 'like', "%{$s}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$s}%"));
            });
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function store(Request $request, BatchInventoryService $inventory): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'product_id' => 'required|integer|exists:products,id',
            'batch_number' => 'required|string|max:120',
            'expiry_date' => 'required|date',
            'received_date' => 'nullable|date',
            'unit_cost' => 'required|numeric|min:0|max:100000000000',
            'selling_price' => 'nullable|numeric|min:0|max:100000000000',
            'quantity' => 'required|numeric|min:0.001|max:100000000',
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
            'idempotency_key' => 'nullable|string|max:140',
            'notes' => 'nullable|string|max:1000',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        $batch = $inventory->receiveBatch($data, (int) $request->user()->id);

        return response()->json(['data' => $batch->load('product:id,name,sku')], 201);
    }

    public function show(Request $request, ProductBatch $batch): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        if (! in_array((int) $batch->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => $batch->load(['product', 'outlet', 'supplier', 'ledgers' => fn ($q) => $q->latest()->limit(50)])]);
    }

    public function adjust(Request $request, ProductBatch $batch, BatchInventoryService $inventory): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $batch->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $data = $request->validate([
            'quantity' => 'required|numeric|min:-100000000|max:100000000',
            'type' => 'nullable|string|max:40',
            'reason' => 'nullable|string|max:1000',
            'idempotency_key' => 'nullable|string|max:140',
        ]);
        $updated = $inventory->adjustBatch(
            $batch,
            $data['quantity'],
            $data['type'] ?? 'adjustment',
            $data['reason'] ?? null,
            (int) $request->user()->id,
            $data['idempotency_key'] ?? null
        );

        return response()->json(['data' => $updated->load('product:id,name,sku')]);
    }

    public function status(Request $request, ProductBatch $batch, BatchInventoryService $inventory): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $batch->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $data = $request->validate([
            'status' => 'required|in:active,quarantined,recalled,expired,damaged',
            'reason' => 'nullable|string|max:1000',
        ]);
        $updated = $inventory->setStatus($batch, $data['status'], $data['reason'] ?? null, (int) $request->user()->id);

        return response()->json(['data' => $updated]);
    }

    public function expiry(Request $request, PharmacyFinanceService $finance): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        $request->validate(['outlet_id' => 'nullable|integer|exists:outlets,id']);
        $outletIds = $this->outletIds($request);
        if ($request->filled('outlet_id')) {
            if (! in_array((int) $request->outlet_id, $outletIds, true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $outletIds = [(int) $request->outlet_id];
        }
        $thresholds = SystemSetting::pharmacyExpiryThresholds($outletIds[0] ?? null);
        $data = collect($outletIds)->map(fn ($id) => ['outlet_id' => $id] + $finance->nearExpiry((int) $id, $thresholds))->all();

        return response()->json(['data' => $data]);
    }
}
