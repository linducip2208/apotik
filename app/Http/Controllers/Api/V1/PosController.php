<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PosHeldCart;
use App\Models\PosShift;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Scopes\OutletScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosController extends Controller
{
    private function outletIds(Request $request): array
    {
        return $request->user()->getAccessibleOutletIds();
    }

    private function outletId(Request $request): int
    {
        $ids = $this->outletIds($request);
        $oid = $request->filled('outlet_id') ? (int) $request->outlet_id : (int) ($ids[0] ?? 0);
        abort_unless(in_array($oid, $ids, true), 403, 'Akses ditolak untuk outlet ini.');

        return $oid;
    }

    private function catalogData(int $outletId, ?string $search = null): array
    {
        $query = Product::with('unit')->where('active', true)
            ->where(fn ($q) => $q->where('outlet_id', $outletId)->orWhereNull('outlet_id'))
            ->orderBy('name');
        if ($search) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")->orWhere('barcode', 'like', "%{$search}%"));
        }
        $stock = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)->where('status', ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today())
            ->selectRaw('product_id, SUM(quantity_available) as qty')->groupBy('product_id')->pluck('qty', 'product_id');
        $out = [];
        foreach ($query->limit(400)->get() as $p) {
            $available = $p->batch_tracked ? (float) ($stock[$p->id] ?? 0) : (float) $p->current_stock;
            if ($available <= 0) {
                continue;
            }
            $out[] = [
                'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'barcode' => $p->barcode,
                'price' => (float) $p->selling_price,
                'class' => Product::PRESCRIPTION_CLASSES[$p->prescription_class] ?? $p->prescription_class,
                'requires_rx' => $p->requiresPrescription(), 'controlled' => $p->isControlled(),
                'unit' => $p->unit?->name ?? 'unit', 'stock' => $available,
            ];
        }

        return $out;
    }

    public function catalog(Request $request): JsonResponse
    {
        $outletId = $this->outletId($request);
        $prescriptions = Prescription::withoutGlobalScope(OutletScope::class)
            ->with('items.product:id,name')->where('outlet_id', $outletId)
            ->whereIn('status', [Prescription::STATUS_VERIFIED, Prescription::STATUS_PARTIALLY_DISPENSED])->latest()->limit(50)->get()
            ->map(fn ($rx) => [
                'id' => $rx->id, 'number' => $rx->prescription_number, 'patient' => $rx->patient_name,
                'items' => $rx->items->filter(fn ($it) => (float) $it->remainingQuantity() > 0)->map(fn ($it) => [
                    'prescription_item_id' => $it->id, 'product_id' => $it->product_id,
                    'name' => $it->medicine_name ?: ($it->product?->name ?? 'Obat'),
                    'remaining' => (float) $it->remainingQuantity(),
                ])->values(),
            ])->values();

        return response()->json([
            'data' => ['products' => $this->catalogData($outletId, $request->query('q')), 'prescriptions' => $prescriptions],
            'meta' => ['outlet_id' => $outletId],
        ]);
    }

    public function barcode(Request $request, string $code): JsonResponse
    {
        $outletId = $this->outletId($request);
        $product = Product::where('active', true)
            ->where(fn ($q) => $q->where('outlet_id', $outletId)->orWhereNull('outlet_id'))
            ->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))->first();
        if (! $product) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }
        $row = collect($this->catalogData($outletId))->firstWhere('id', $product->id);
        if (! $row) {
            return response()->json(['message' => 'Stok produk tidak tersedia di outlet ini.'], 422);
        }

        return response()->json(['data' => $row]);
    }

    public function holds(Request $request): JsonResponse
    {
        $outletId = $this->outletId($request);
        $holds = PosHeldCart::where('outlet_id', $outletId)->where('user_id', $request->user()->id)->latest('id')->get()
            ->map(fn ($h) => ['id' => $h->id, 'label' => $h->label, 'payload' => $h->payloadArray(), 'created_at' => $h->created_at?->toIso8601String()]);

        return response()->json(['data' => $holds]);
    }

    public function holdStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'label' => 'nullable|string|max:120',
            'payload' => 'required',
        ]);
        abort_unless(in_array((int) $data['outlet_id'], $this->outletIds($request), true), 403);
        $payload = is_array($data['payload']) ? $data['payload'] : json_decode((string) $data['payload'], true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Payload tidak valid.'], 422);
        }
        $hold = PosHeldCart::create([
            'outlet_id' => $data['outlet_id'], 'user_id' => $request->user()->id,
            'label' => $data['label'] ?? 'Held cart', 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        return response()->json(['data' => ['id' => $hold->id, 'label' => $hold->label]], 201);
    }

    public function holdDestroy(Request $request, PosHeldCart $hold): JsonResponse
    {
        abort_unless(in_array((int) $hold->outlet_id, $this->outletIds($request), true) && (int) $hold->user_id === (int) $request->user()->id, 404);
        $hold->delete();

        return response()->json(['message' => 'Held cart dihapus.']);
    }

    public function currentShift(Request $request): JsonResponse
    {
        $outletId = $this->outletId($request);
        $shift = PosShift::where('outlet_id', $outletId)->where('user_id', $request->user()->id)->where('status', 'open')->latest('id')->first();

        return response()->json(['data' => $shift]);
    }

    public function shiftOpen(Request $request): JsonResponse
    {
        $data = $request->validate(['outlet_id' => 'required|integer|exists:outlets,id', 'opening_cash' => 'required|numeric|min:0']);
        abort_unless(in_array((int) $data['outlet_id'], $this->outletIds($request), true), 403);
        if (PosShift::where('outlet_id', $data['outlet_id'])->where('user_id', $request->user()->id)->where('status', 'open')->exists()) {
            return response()->json(['message' => 'Masih ada shift terbuka.'], 422);
        }
        $shift = PosShift::create(['outlet_id' => $data['outlet_id'], 'user_id' => $request->user()->id, 'opened_at' => now(), 'opening_cash' => $data['opening_cash'], 'status' => 'open']);

        return response()->json(['data' => $shift], 201);
    }

    public function shiftClose(Request $request, PosShift $shift): JsonResponse
    {
        abort_unless(in_array((int) $shift->outlet_id, $this->outletIds($request), true) && (int) $shift->user_id === (int) $request->user()->id, 404);
        abort_if($shift->status !== 'open', 422, 'Shift sudah ditutup.');
        $data = $request->validate(['closing_cash' => 'required|numeric|min:0', 'notes' => 'nullable|string|max:1000']);
        $cash = (float) \App\Models\Payment::whereHas('paymentMethod', fn ($q) => $q->where('code', 'CASH'))
            ->whereHas('order', fn ($q) => $q->withoutGlobalScope(OutletScope::class)->where('outlet_id', $shift->outlet_id)->where('user_id', $shift->user_id)->where('created_at', '>=', $shift->opened_at)->where('order_status', '!=', 'cancelled'))->sum('amount');
        $expected = (float) $shift->opening_cash + $cash;
        $shift->update([
            'closed_at' => now(), 'closing_cash' => $data['closing_cash'], 'expected_cash' => $expected,
            'difference' => round((float) $data['closing_cash'] - $expected, 2), 'status' => 'closed', 'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['data' => $shift->fresh()]);
    }
}
