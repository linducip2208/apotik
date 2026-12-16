<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\Prescription;
use App\Scopes\OutletScope;
use App\Services\Pharmacy\PrescriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        $request->validate([
            'status' => 'nullable|string|max:30',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'search' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);
        $query = Prescription::withoutGlobalScope(OutletScope::class)
            ->with(['items.product:id,name', 'outlet:id,name'])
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
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('prescription_number', 'like', "%{$s}%")
                    ->orWhere('patient_name', 'like', "%{$s}%")
                    ->orWhere('practitioner_name', 'like', "%{$s}%");
            });
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function store(Request $request, PrescriptionService $service): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'patient_name' => 'required|string|max:255',
            'patient_age' => 'nullable|integer|min:0|max:150',
            'patient_gender' => 'nullable|string|max:20',
            'patient_phone' => 'nullable|string|max:40',
            'practitioner_name' => 'required|string|max:255',
            'practitioner_license_number' => 'nullable|string|max:100',
            'prescribed_date' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
            'idempotency_key' => 'nullable|string|max:100',
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.medicine_name' => 'nullable|string|max:255',
            'items.*.strength' => 'nullable|string|max:100',
            'items.*.dosage' => 'nullable|string|max:100',
            'items.*.frequency' => 'nullable|string|max:100',
            'items.*.duration' => 'nullable|string|max:100',
            'items.*.quantity_prescribed' => 'required|numeric|min:0.001|max:100000',
            'items.*.refill_allowed' => 'nullable|boolean',
            'items.*.refill_count' => 'nullable|integer|min:0|max:20',
            'items.*.instructions' => 'nullable|string|max:1000',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $rx = $service->create($data, $request->user());

        return response()->json(['data' => $rx->load('items.product:id,name')], 201);
    }

    public function show(Request $request, Prescription $prescription): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        if (! in_array((int) $prescription->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => $prescription->load(['items.product', 'dispensings.dispenser:id,name', 'verifier:id,name', 'outlet:id,name'])]);
    }

    public function verify(Request $request, Prescription $prescription, PrescriptionService $service): JsonResponse
    {
        if (! in_array((int) $prescription->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $rx = $service->verify($prescription, $request->user());

        return response()->json(['data' => $rx]);
    }

    public function reject(Request $request, Prescription $prescription, PrescriptionService $service): JsonResponse
    {
        if (! in_array((int) $prescription->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $rx = $service->reject($prescription, $request->user(), $data['reason']);

        return response()->json(['data' => $rx]);
    }

    public function uploadDocument(Request $request, Prescription $prescription, PrescriptionService $service): JsonResponse
    {
        if (! in_array((int) $prescription->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $request->validate([
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $rx = $service->storeDocument($prescription, $request->file('document'), $request->user());

        return response()->json([
            'data' => [
                'id' => $rx->id,
                'prescription_number' => $rx->prescription_number,
                'document_uploaded_at' => $rx->document_uploaded_at?->toIso8601String(),
                'document_original_name' => $rx->document_original_name,
            ],
        ], 201);
    }

    public function downloadDocument(Request $request, Prescription $prescription, PrescriptionService $service): mixed
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        if (! in_array((int) $prescription->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $payload = $service->documentPayload($prescription);

        return response($payload['content'], 200, [
            'Content-Type' => $payload['mime'],
            'Content-Disposition' => 'attachment; filename="'.addslashes($payload['name']).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function cancel(Request $request, Prescription $prescription, PrescriptionService $service): JsonResponse
    {
        if (! in_array((int) $prescription->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $rx = $service->cancel($prescription, $request->user());

        return response()->json(['data' => $rx]);
    }
}
