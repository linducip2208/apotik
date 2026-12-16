<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\ProductBatch;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Scopes\OutletScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierReturnController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian')) {
            return $deny;
        }
        $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'status' => 'nullable|string|max:30',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);
        $query = SupplierReturn::withoutGlobalScope(OutletScope::class)
            ->with(['supplier:id,name', 'outlet:id,name', 'items.product:id,name', 'items.batch:id,batch_number,expiry_date'])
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

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'purchase_order_id' => 'nullable|integer|exists:purchase_orders,id',
            'outlet_id' => 'required|integer|exists:outlets,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.batch_id' => 'nullable|integer|exists:product_batches,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.unit_price' => 'required|numeric|min:0|max:100000000000',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        foreach ($data['items'] as $idx => $row) {
            if (! empty($row['batch_id'])) {
                $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->where('id', (int) $row['batch_id'])->first();
                if (! $batch || (int) $batch->outlet_id !== (int) $data['outlet_id'] || (int) $batch->product_id !== (int) $row['product_id']) {
                    throw ValidationException::withMessages(["items.$idx.batch_id" => 'Batch retur supplier tidak valid untuk produk/outlet ini.']);
                }
            }
        }

        $retur = DB::transaction(function () use ($data, $request) {
            $total = collect($data['items'])->sum(fn ($i) => $i['unit_price'] * $i['quantity']);
            $retur = SupplierReturn::withoutGlobalScope(OutletScope::class)->create([
                'return_number' => SupplierReturn::generateNumber(),
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'outlet_id' => $data['outlet_id'],
                'user_id' => $request->user()->id,
                'total_amount' => $total,
                'status' => 'draft',
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $i) {
                SupplierReturnItem::create([
                    'supplier_return_id' => $retur->id,
                    'product_id' => $i['product_id'],
                    'batch_id' => $i['batch_id'] ?? null,
                    'quantity' => $i['quantity'],
                    'unit_price' => $i['unit_price'],
                    'subtotal' => $i['unit_price'] * $i['quantity'],
                    'reason' => $data['reason'],
                ]);
            }

            return $retur;
        });

        return response()->json(['data' => $retur->load(['items.batch', 'supplier:id,name'])], 201);
    }

    public function receive(Request $request, SupplierReturn $supplierReturn): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $supplierReturn->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        if ($supplierReturn->status === 'received') {
            return response()->json(['data' => $supplierReturn->fresh()->load('items.batch'), 'message' => 'Retur sudah diterima sebelumnya.']);
        }
        if (! in_array($supplierReturn->status, ['draft', 'submitted'], true)) {
            return response()->json(['message' => 'Status retur tidak dapat diterima.'], 422);
        }
        $supplierReturn->markReceived();

        return response()->json(['data' => $supplierReturn->fresh()->load('items.batch')]);
    }
}
