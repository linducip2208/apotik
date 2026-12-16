<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PosHeldCart;
use App\Models\PosShift;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\SystemSetting;
use App\Scopes\OutletScope;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosWebController extends Controller
{
    private function needPos(): void
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('view-farmasi') || $user?->hasPermission('pos-access') || $user?->hasPermission('*'), 403, 'Anda tidak memiliki akses POS.');
    }

    private function outletIds(): array
    {
        return auth()->user()?->getAccessibleOutletIds() ?? [];
    }

    private function selectedOutletId(Request $request): int
    {
        $ids = $this->outletIds();
        $oid = $request->filled('outlet_id') ? (int) $request->outlet_id : (int) ($ids[0] ?? 0);
        abort_if(! in_array($oid, $ids, true), 403, 'Akses ditolak untuk outlet ini.');
        abort_if($oid <= 0, 403, 'Tidak ada outlet yang dapat diakses.');

        return $oid;
    }

    private function productsForOutlet(int $outletId, ?string $search = null): array
    {
        $query = Product::with('unit')
            ->where('active', true)
            ->where(fn ($q) => $q->where('outlet_id', $outletId)->orWhereNull('outlet_id'))
            ->orderBy('name');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%");
            });
        }
        $products = $query->limit(400)->get();

        $stockByProduct = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today())
            ->selectRaw('product_id, SUM(quantity_available) as qty')
            ->groupBy('product_id')->pluck('qty', 'product_id');

        $data = [];
        foreach ($products as $p) {
            $available = $p->batch_tracked
                ? (float) ($stockByProduct[$p->id] ?? 0)
                : (float) $p->current_stock;
            if ($available <= 0) {
                continue;
            }
            $data[] = [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'price' => (float) $p->selling_price,
                'class' => Product::PRESCRIPTION_CLASSES[$p->prescription_class] ?? $p->prescription_class,
                'requires_rx' => $p->requiresPrescription(),
                'controlled' => $p->isControlled(),
                'unit' => $p->unit?->name ?? 'unit',
                'stock' => $available,
            ];
        }

        return $data;
    }

    private function prescriptionsForOutlet(int $outletId): array
    {
        $rxData = [];
        $rxs = Prescription::withoutGlobalScope(OutletScope::class)
            ->with(['items.product:id,name'])
            ->where('outlet_id', $outletId)
            ->whereIn('status', [Prescription::STATUS_VERIFIED, Prescription::STATUS_PARTIALLY_DISPENSED])
            ->latest()->limit(100)->get();
        foreach ($rxs as $rx) {
            $items = [];
            foreach ($rx->items as $it) {
                $remaining = (float) $it->remainingQuantity();
                if ($remaining <= 0) {
                    continue;
                }
                $items[] = [
                    'prescription_item_id' => $it->id,
                    'product_id' => $it->product_id,
                    'name' => $it->medicine_name ?: ($it->product?->name ?? 'Obat'),
                    'remaining' => $remaining,
                ];
            }
            if ($items) {
                $rxData[] = [
                    'id' => $rx->id,
                    'number' => $rx->prescription_number,
                    'patient' => $rx->patient_name,
                    'practitioner' => $rx->practitioner_name,
                    'items' => $items,
                ];
            }
        }

        return $rxData;
    }

    public function index(Request $request)
    {
        $this->needPos();
        $outletId = $this->selectedOutletId($request);
        $outlets = auth()->user()->accessibleOutlets()->get(['id', 'name']);
        $products = $this->productsForOutlet($outletId);
        $rxData = $this->prescriptionsForOutlet($outletId);
        $paymentMethods = PaymentMethod::where('active', true)->orderBy('name')->get(['id', 'name', 'code']);
        $customers = Customer::where('active', true)->orderBy('name')->limit(300)->get(['id', 'name', 'phone']);
        $shift = PosShift::where('outlet_id', $outletId)->where('user_id', auth()->id())->where('status', 'open')->latest('id')->first();
        $holds = PosHeldCart::where('outlet_id', $outletId)->where('user_id', auth()->id())->latest('id')->limit(50)->get()
            ->map(fn ($h) => ['id' => $h->id, 'label' => $h->label, 'created_at' => $h->created_at?->format('H:i'), 'payload' => $h->payloadArray()]);
        $todayOrders = Order::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)->whereDate('created_at', today())->latest('id')->limit(15)->get();

        return view('pos.index', compact('outletId', 'outlets', 'products', 'rxData', 'paymentMethods', 'customers', 'shift', 'holds', 'todayOrders'));
    }

    public function products(Request $request)
    {
        $this->needPos();
        $outletId = $this->selectedOutletId($request);
        $search = trim((string) $request->query('q', ''));

        return response()->json(['data' => $this->productsForOutlet($outletId, $search ?: null)]);
    }

    public function barcode(Request $request, string $code)
    {
        $this->needPos();
        $outletId = $this->selectedOutletId($request);
        $product = Product::where('active', true)
            ->where(fn ($q) => $q->where('outlet_id', $outletId)->orWhereNull('outlet_id'))
            ->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))->first();
        if (! $product) {
            return response()->json(['message' => 'Produk dengan barcode/SKU tersebut tidak ditemukan.'], 404);
        }
        $row = collect($this->productsForOutlet($outletId))->firstWhere('id', $product->id);
        if (! $row) {
            return response()->json(['message' => 'Stok produk tidak tersedia di outlet ini.'], 422);
        }

        return response()->json(['data' => $row]);
    }

    public function checkout(Request $request, CheckoutService $checkout)
    {
        $this->needPos();
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'prescription_id' => 'nullable|integer|exists:prescriptions,id',
            'notes' => 'nullable|string|max:2000',
            'client_uuid' => 'nullable|string|max:100',
            'use_tax' => 'nullable|boolean',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.unit_id' => 'nullable|integer|exists:units,id',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.prescription_item_id' => 'nullable|integer|exists:prescription_items,id',
            'payments' => 'required|array|min:1|max:10',
            'payments.*.payment_method_id' => 'required|integer|exists:payment_methods,id',
            'payments.*.amount' => 'required|numeric|min:0|max:100000000000',
        ]);

        $outletId = (int) $data['outlet_id'];
        abort_unless(in_array($outletId, $this->outletIds(), true), 403, 'Akses ditolak untuk outlet ini.');

        $items = array_map(fn ($row) => [
            'product_id' => (int) $row['product_id'],
            'quantity' => (int) $row['quantity'],
            'discount_percent' => (float) ($row['discount_percent'] ?? 0),
            'unit_id' => ! empty($row['unit_id']) ? (int) $row['unit_id'] : null,
            'prescription_item_id' => ! empty($row['prescription_item_id']) ? (int) $row['prescription_item_id'] : null,
        ], $data['items']);

        $order = $checkout->checkout([
            'client_uuid' => $data['client_uuid'] ?? (string) Str::uuid(),
            'outlet_id' => $outletId,
            'customer_id' => $data['customer_id'] ?? null,
            'prescription_id' => $data['prescription_id'] ?? null,
            'items' => $items,
            'payments' => $data['payments'],
            'notes' => $data['notes'] ?? null,
            'use_tax' => (bool) ($data['use_tax'] ?? false),
        ], (int) auth()->id());

        session(['last_pos_order_id' => $order->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'total_amount' => (float) $order->total_amount,
                    'receipt_url' => url('/app/orders/'.$order->id.'/receipt'),
                ],
            ], 201);
        }

        return redirect('/app/orders/'.$order->id.'/receipt')->with('success', 'Transaksi POS berhasil: '.$order->order_number);
    }

    public function display(Request $request)
    {
        $this->needPos();
        $outletId = $this->selectedOutletId($request);
        $order = session('last_pos_order_id')
            ? Order::withoutGlobalScope(OutletScope::class)->with(['orderItems.product', 'payments.paymentMethod'])->find(session('last_pos_order_id'))
            : Order::withoutGlobalScope(OutletScope::class)->with(['orderItems.product', 'payments.paymentMethod'])
                ->where('outlet_id', $outletId)->whereDate('created_at', today())->latest('id')->first();

        return view('pos.display', ['order' => $order, 'outletId' => $outletId, 'outlets' => auth()->user()->accessibleOutlets()->get(['id', 'name'])]);
    }

    public function holds(Request $request)
    {
        $this->needPos();
        $outletId = $this->selectedOutletId($request);
        $holds = PosHeldCart::where('outlet_id', $outletId)->where('user_id', auth()->id())->latest('id')->get();

        return response()->json(['data' => $holds->map(fn ($h) => [
            'id' => $h->id, 'label' => $h->label, 'created_at' => $h->created_at?->toIso8601String(), 'payload' => $h->payloadArray(),
        ])]);
    }

    public function holdStore(Request $request)
    {
        $this->needPos();
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'label' => 'nullable|string|max:120',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'prescription_id' => 'nullable|integer|exists:prescriptions,id',
            'payload' => 'required',
        ]);
        abort_unless(in_array((int) $data['outlet_id'], $this->outletIds(), true), 403);
        $payload = is_array($data['payload']) ? $data['payload'] : json_decode((string) $data['payload'], true);
        if (! is_array($payload)) {
            throw ValidationException::withMessages(['payload' => 'Payload keranjang tidak valid.']);
        }
        $hold = PosHeldCart::create([
            'outlet_id' => (int) $data['outlet_id'],
            'user_id' => auth()->id(),
            'label' => $data['label'] ?? 'Tahan '.now()->format('H:i'),
            'customer_id' => $data['customer_id'] ?? null,
            'prescription_id' => $data['prescription_id'] ?? null,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $hold->id, 'label' => $hold->label]], 201);
        }

        return back()->with('success', 'Keranjang ditahan.');
    }

    public function holdShow(Request $request, PosHeldCart $hold)
    {
        $this->needPos();
        abort_unless(in_array((int) $hold->outlet_id, $this->outletIds(), true) && (int) $hold->user_id === (int) auth()->id(), 404);

        return response()->json(['data' => ['id' => $hold->id, 'label' => $hold->label, 'payload' => $hold->payloadArray()]]);
    }

    public function holdDestroy(Request $request, PosHeldCart $hold)
    {
        $this->needPos();
        abort_unless(in_array((int) $hold->outlet_id, $this->outletIds(), true) && (int) $hold->user_id === (int) auth()->id(), 404);
        $hold->delete();
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Keranjang dihapus.']);
        }

        return back()->with('success', 'Keranjang tahanan dihapus.');
    }

    public function shiftOpen(Request $request)
    {
        $this->needPos();
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'opening_cash' => 'required|numeric|min:0|max:1000000000',
        ]);
        $outletId = (int) $data['outlet_id'];
        abort_unless(in_array($outletId, $this->outletIds(), true), 403);
        $open = PosShift::where('outlet_id', $outletId)->where('user_id', auth()->id())->where('status', 'open')->exists();
        if ($open) {
            return back()->withErrors(['shift' => 'Masih ada shift terbuka untuk outlet ini.']);
        }
        PosShift::create([
            'outlet_id' => $outletId,
            'user_id' => auth()->id(),
            'opened_at' => now(),
            'opening_cash' => $data['opening_cash'],
            'status' => 'open',
        ]);

        return back()->with('success', 'Shift dibuka.');
    }

    public function shiftClose(Request $request, PosShift $shift)
    {
        $this->needPos();
        abort_unless(in_array((int) $shift->outlet_id, $this->outletIds(), true) && (int) $shift->user_id === (int) auth()->id(), 404);
        abort_if($shift->status !== 'open', 422, 'Shift sudah ditutup.');
        $data = $request->validate([
            'closing_cash' => 'required|numeric|min:0|max:1000000000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $cashSales = (float) Payment::whereHas('paymentMethod', fn ($q) => $q->where('code', 'CASH'))
            ->whereHas('order', function ($q) use ($shift) {
                $q->withoutGlobalScope(OutletScope::class)
                    ->where('outlet_id', $shift->outlet_id)
                    ->where('user_id', $shift->user_id)
                    ->where('created_at', '>=', $shift->opened_at)
                    ->where('order_status', '!=', 'cancelled');
            })->sum('amount');
        $expected = (float) $shift->opening_cash + $cashSales;
        $difference = round((float) $data['closing_cash'] - $expected, 2);
        $shift->update([
            'closed_at' => now(),
            'closing_cash' => $data['closing_cash'],
            'expected_cash' => $expected,
            'difference' => $difference,
            'status' => 'closed',
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Shift ditutup. Selisih kas: Rp '.number_format($difference, 0, ',', '.'));
    }

    public function voidOrder(Request $request, Order $order)
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('view-farmasi') || $user?->hasPermission('view-transaksi') || $user?->hasPermission('*'), 403);
        abort_unless(in_array((int) $order->outlet_id, $this->outletIds(), true), 403, 'Akses ditolak untuk outlet ini.');
        abort_if($order->order_status === 'cancelled', 422, 'Order sudah dibatalkan.');
        $order->update(['order_status' => 'cancelled', 'payment_status' => 'refunded', 'remaining_amount' => 0]);

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $order->id, 'order_status' => 'cancelled']]);
        }

        return back()->with('success', 'Transaksi '.$order->order_number.' dibatalkan dan stok dipulihkan.');
    }
}
