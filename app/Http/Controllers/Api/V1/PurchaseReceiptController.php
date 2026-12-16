<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Scopes\OutletScope;
use App\Services\Pharmacy\PurchaseReceivingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseReceiptController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian')) {
            return $deny;
        }
        $request->validate([
            'purchase_order_id' => 'nullable|integer|exists:purchase_orders,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);
        $query = PurchaseReceipt::withoutGlobalScope(OutletScope::class)
            ->with(['items.batch:id,batch_number,expiry_date,quantity_available,status', 'purchaseOrder:id,po_number,status'])
            ->whereIn('outlet_id', $this->outletIds($request))
            ->latest();

        if ($request->filled('purchase_order_id')) {
            $query->where('purchase_order_id', (int) $request->purchase_order_id);
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function show(Request $request, PurchaseReceipt $receipt): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian')) {
            return $deny;
        }
        if (! in_array((int) $receipt->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => $receipt->load(['items.batch', 'purchaseOrder', 'outlet', 'user:id,name'])]);
    }

    public function store(Request $request, PurchaseOrder $purchaseOrder, PurchaseReceivingService $service): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'pembelian', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $purchaseOrder->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        $data = $request->validate([
            'received_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'idempotency_key' => 'nullable|string|max:100',
            'items' => 'required|array|min:1|max:200',
            'items.*.purchase_order_item_id' => 'required|integer|exists:purchase_order_items,id',
            'items.*.quantity' => 'required|numeric|min:0.001|max:100000000',
            'items.*.batch_number' => 'required|string|max:120',
            'items.*.expiry_date' => 'required|date|after_or_equal:today',
            'items.*.unit_cost' => 'nullable|numeric|min:0|max:100000000000',
            'items.*.selling_price' => 'nullable|numeric|min:0|max:100000000000',
        ]);
        $receipt = $service->receive($purchaseOrder, $data, (int) $request->user()->id);

        return response()->json([
            'data' => $receipt->load(['items.batch', 'purchaseOrder:id,po_number,status']),
            'purchase_order_status' => $purchaseOrder->fresh()->status,
        ], 201);
    }
}
