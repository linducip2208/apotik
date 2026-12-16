<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\Retur;
use App\Models\ReturnItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi')) {
            return $deny;
        }
        $request->validate([
            'status' => 'nullable|string|max:30',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'per_page' => 'nullable|integer|min:1',
        ]);

        $query = Retur::with(['order', 'outlet', 'user', 'returnItems.product'])
            ->whereIn('outlet_id', $this->outletIds($request))
            ->latest();
        foreach (['status', 'outlet_id'] as $f) {
            if ($request->filled($f)) {
                $query->where($f, $request->input($f));
            }
        }

        return $this->envelope($query->paginate($this->perPage($request)));
    }

    public function show(Request $request, Retur $retur): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi')) {
            return $deny;
        }
        if (! in_array((int) $retur->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        return response()->json(['data' => $retur->load(['order', 'outlet', 'user', 'returnItems.product'])]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi', 'create')) {
            return $deny;
        }
        $data = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.disposition' => 'nullable|in:sellable,quarantine,damaged,destroyed',
            'items.*.batch_id' => 'nullable|integer|exists:product_batches,id',
            'items.*.batches' => 'nullable|array|max:50',
            'items.*.batches.*.batch_id' => 'required_with:items.*.batches|integer|exists:product_batches,id',
            'items.*.batches.*.quantity' => 'required_with:items.*.batches|integer|min:1|max:100000',
            'items.*.batches.*.disposition' => 'nullable|in:sellable,quarantine,damaged,destroyed',
        ]);

        $order = \App\Models\Order::findOrFail($data['order_id']);
        if (! in_array((int) $order->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }

        // Validasi batch eksplisit (jika dikirim): harus milik outlet + produk yang sama.
        foreach ($data['items'] as $idx => $row) {
            $batchRows = $row['batches'] ?? (isset($row['batch_id']) ? [[
                'batch_id' => $row['batch_id'],
                'quantity' => $row['quantity'],
                'disposition' => $row['disposition'] ?? 'sellable',
            ]] : []);
            if (! $batchRows) {
                continue;
            }
            $sum = 0;
            foreach ($batchRows as $b) {
                $batch = \App\Models\ProductBatch::withoutGlobalScope(\App\Scopes\OutletScope::class)
                    ->where('id', (int) $b['batch_id'])->first();
                if (! $batch || (int) $batch->outlet_id !== (int) $order->outlet_id
                    || (int) $batch->product_id !== (int) $row['product_id']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "items.$idx.batches" => 'Batch retur tidak valid untuk produk/outlet transaksi.',
                    ]);
                }
                $sum += (int) $b['quantity'];
            }
            if ($sum !== (int) $row['quantity']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "items.$idx.batches" => 'Total kuantitas batch harus sama dengan kuantitas retur.',
                ]);
            }
        }

        try {
            Retur::assertCumulativeQty($order, collect($data['items'])->map(fn ($i) => [
                'product_id' => (int) $i['product_id'],
                'quantity' => (int) $i['quantity'],
            ])->all());
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        }

        $retur = DB::transaction(function () use ($data, $order, $request) {
            $total = 0;
            foreach ($data['items'] as $i) {
                $price = $i['unit_price'] ?? (float) (\App\Models\OrderItem::where('order_id', $order->id)
                    ->where('product_id', $i['product_id'])->value('unit_price') ?? 0);
                $total += $price * $i['quantity'];
            }
            $retur = Retur::create([
                'order_id' => $order->id,
                'outlet_id' => $order->outlet_id,
                'user_id' => $request->user()->id,
                'type' => 'customer_return',
                'total_amount' => $total,
                'reason' => $data['reason'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $i) {
                $price = $i['unit_price'] ?? (float) (\App\Models\OrderItem::where('order_id', $order->id)
                    ->where('product_id', $i['product_id'])->value('unit_price') ?? 0);
                $returnItem = ReturnItem::create([
                    'return_id' => $retur->id,
                    'product_id' => $i['product_id'],
                    'quantity' => $i['quantity'],
                    'disposition' => $i['disposition'] ?? 'sellable',
                    'unit_price' => $price,
                    'subtotal' => $price * $i['quantity'],
                ]);
                $batchRows = $i['batches'] ?? (isset($i['batch_id']) ? [[
                    'batch_id' => $i['batch_id'],
                    'quantity' => $i['quantity'],
                    'disposition' => $i['disposition'] ?? 'sellable',
                ]] : []);
                foreach ($batchRows as $b) {
                    $batch = \App\Models\ProductBatch::withoutGlobalScope(\App\Scopes\OutletScope::class)
                        ->where('id', (int) $b['batch_id'])->first();
                    \App\Models\ReturnItemBatch::create([
                        'return_item_id' => $returnItem->id,
                        'batch_id' => $batch->id,
                        'quantity' => $b['quantity'],
                        'unit_cost' => $batch->unit_cost,
                        'disposition' => $b['disposition'] ?? $i['disposition'] ?? 'sellable',
                    ]);
                }
            }

            return $retur;
        });

        return response()->json(['data' => $retur->load('returnItems')], 201);
    }

    /**
     * Setujui retur — set status completed; event model otomatis
     * mengembalikan stok + movement + refund pembayaran (idempoten).
     */
    public function approve(Request $request, Retur $retur): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $retur->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        if ($retur->status === 'completed') {
            return response()->json(['data' => $retur, 'message' => 'Retur sudah selesai sebelumnya.']);
        }
        if ($retur->status !== 'pending') {
            return response()->json(['message' => 'Hanya retur pending yang bisa disetujui.'], 422);
        }

        $retur->update(['status' => 'completed']);

        return response()->json(['data' => $retur->fresh()->load('returnItems')]);
    }

    /** Tolak retur: pending → rejected (terminal, tanpa efek stok/jurnal). */
    public function reject(Request $request, Retur $retur): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'transaksi', 'edit')) {
            return $deny;
        }
        if (! in_array((int) $retur->outlet_id, $this->outletIds($request), true)) {
            return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
        }
        if ($retur->status === 'rejected') {
            return response()->json(['data' => $retur, 'message' => 'Retur sudah ditolak sebelumnya.']);
        }
        if ($retur->status !== 'pending') {
            return response()->json(['message' => 'Hanya retur pending yang bisa ditolak.'], 422);
        }

        $retur->update(['status' => 'rejected']);

        return response()->json(['data' => $retur->fresh()->load('returnItems')]);
    }
}
