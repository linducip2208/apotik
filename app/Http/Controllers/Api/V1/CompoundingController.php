<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\CompoundingPreparation;
use App\Scopes\OutletScope;
use App\Services\Pharmacy\CompoundingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompoundingController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'status' => 'nullable|string|max:30',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);
        $query = CompoundingPreparation::withoutGlobalScope(OutletScope::class)
            ->with(['ingredients.product:id,name', 'prescription:id,prescription_number,patient_name', 'outlet:id,name'])
            ->whereIn('outlet_id', $this->outletIds($request))
            ->latest();

        if ($request->filled('outlet_id')) {
            if (! in_array((int) $request->outlet_id, $this->outletIds($request), true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $query->where('outlet_id', (int) $request->outlet_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function store(Request $request, CompoundingService $service): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'prescription_id' => 'required|integer|exists:prescriptions,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'preparation_type' => 'nullable|in:'.implode(',', CompoundingService::TYPES),
            'name' => 'required|string|max:255',
            'quantity' => 'nullable|numeric|min:0.001|max:100000',
            'unit_label' => 'nullable|string|max:60',
            'packaging_cost' => 'nullable|numeric|min:0|max:100000000',
            'service_fee' => 'nullable|numeric|min:0|max:100000000',
            'price' => 'nullable|numeric|min:0|max:1000000000',
            'idempotency_key' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'ingredients' => 'required|array|min:1|max:100',
            'ingredients.*.product_id' => 'required|integer|exists:products,id',
            'ingredients.*.unit_id' => 'nullable|integer|exists:units,id',
            'ingredients.*.quantity' => 'required|numeric|min:0.001|max:100000',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $prep = $service->create($data, $request->user());

        return response()->json(['data' => $prep->load(['ingredients.product:id,name', 'prescription:id,prescription_number,patient_name'])], 201);
    }

    public function show(Request $request, CompoundingPreparation $preparation): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        if (! in_array((int) $preparation->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => $preparation->load(['ingredients.product', 'consumptions.batch', 'prescription', 'verifier:id,name'])]);
    }

    public function verify(Request $request, CompoundingPreparation $preparation, CompoundingService $service): JsonResponse
    {
        if (! in_array((int) $preparation->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $prep = $service->verify($preparation, $request->user());

        return response()->json(['data' => $prep]);
    }

    public function dispense(Request $request, CompoundingPreparation $preparation, CompoundingService $service): JsonResponse
    {
        if (! in_array((int) $preparation->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $prep = $service->dispense($preparation, $request->user());

        return response()->json(['data' => $prep->load('consumptions'), 'label' => $service->labelData($prep)]);
    }
}
