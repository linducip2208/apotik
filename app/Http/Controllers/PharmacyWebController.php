<?php

namespace App\Http\Controllers;

use App\Models\CompoundingPreparation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemBatch;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Retur;
use App\Models\ReturnItem;
use App\Models\ReturnItemBatch;
use App\Models\SystemSetting;
use App\Models\Unit;
use App\Scopes\OutletScope;
use App\Services\CheckoutService;
use App\Services\Pharmacy\BatchInventoryService;
use App\Services\Pharmacy\CompoundingService;
use App\Services\Pharmacy\PharmacyFinanceService;
use App\Services\Pharmacy\PharmacyRegulatoryService;
use App\Services\Pharmacy\PrescriptionService;
use App\Services\Pharmacy\PurchaseReceivingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PharmacyWebController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses modul farmasi.');
    }

    private function outletIds(): array
    {
        return auth()->user()?->getAccessibleOutletIds() ?? [];
    }

    private function selectedOutlet(Request $request): ?int
    {
        $ids = $this->outletIds();
        $oid = $request->filled('outlet_id') ? (int) $request->outlet_id : ($ids[0] ?? null);
        if ($oid !== null && ! in_array($oid, $ids, true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }

        return $oid;
    }

    private function outlets()
    {
        return auth()->user()->accessibleOutlets()->get(['id', 'name']);
    }

    public function dashboard(Request $request, PharmacyFinanceService $finance)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $summary = $outletId ? $finance->summary($outletId, now()->startOfMonth()->toDateString(), now()->toDateString()) : [];
        $near = $outletId ? $finance->nearExpiry($outletId, SystemSetting::pharmacyExpiryThresholds($outletId)) : ['items' => [], 'buckets' => []];
        $counts = [
            'medicines' => Product::where('batch_tracked', true)->count(),
            'batches' => ProductBatch::withoutGlobalScope(OutletScope::class)->whereIn('outlet_id', $this->outletIds())->count(),
            'pending_rx' => Prescription::withoutGlobalScope(OutletScope::class)->whereIn('outlet_id', $this->outletIds())->where('status', 'draft')->count(),
            'pending_compounding' => CompoundingPreparation::withoutGlobalScope(OutletScope::class)->whereIn('outlet_id', $this->outletIds())->where('status', 'draft')->count(),
        ];
        $recentBatches = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->with('product:id,name')
            ->whereIn('outlet_id', $this->outletIds())
            ->latest()->limit(8)->get();

        return view('app.pharmacy.dashboard', compact('summary', 'near', 'counts', 'recentBatches', 'outletId'));
    }

    public function medicines(Request $request)
    {
        $this->need('view-farmasi');
        $search = $request->input('search');
        $query = Product::with(['unit', 'sellingUnit', 'purchaseUnit', 'category'])
            ->where('active', true);
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%")
                    ->orWhere('active_ingredients', 'like', "%{$search}%");
            });
        }
        if ($request->filled('prescription_class')) {
            $query->where('prescription_class', $request->prescription_class);
        }
        $medicines = $query->orderBy('name')->paginate(25)->withQueryString();
        $units = Unit::orderBy('name')->get(['id', 'name']);
        $outlets = $this->outlets();

        return view('app.pharmacy.medicines', compact('medicines', 'units', 'outlets'));
    }

    public function medicineStore(Request $request)
    {
        $this->need('create-farmasi');
        $data = $this->validateMedicine($request);
        if (isset($data['outlet_id']) && $data['outlet_id'] !== null
            && ! in_array((int) $data['outlet_id'], $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $class = $data['prescription_class'] ?? 'bebas';
        $data['requires_prescription'] = in_array($class, Product::PRESCRIPTION_REQUIRED_CLASSES, true)
            || $request->boolean('requires_prescription');
        $data['batch_tracked'] = $request->boolean('batch_tracked', true);
        Product::create($data + ['active' => true]);

        return redirect('/app/pharmacy/medicines')->with('success', 'Obat berhasil ditambahkan.');
    }

    public function medicineUpdate(Request $request, Product $product)
    {
        $this->need('edit-farmasi');
        if ($product->outlet_id !== null && ! in_array((int) $product->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk produk outlet ini.');
        }
        $data = $this->validateMedicine($request, $product->id);
        if (isset($data['outlet_id']) && $data['outlet_id'] !== null
            && ! in_array((int) $data['outlet_id'], $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $class = $data['prescription_class'] ?? $product->prescription_class;
        $data['requires_prescription'] = in_array($class, Product::PRESCRIPTION_REQUIRED_CLASSES, true)
            || $request->boolean('requires_prescription');
        $data['batch_tracked'] = $request->boolean('batch_tracked', $product->batch_tracked);
        $product->update($data);

        return redirect('/app/pharmacy/medicines?search='.urlencode($product->name))->with('success', 'Obat diperbarui.');
    }

    private function validateMedicine(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'active_ingredients' => 'nullable|string|max:2000',
            'strength' => 'nullable|string|max:100',
            'dosage_form' => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'registration_number' => 'nullable|string|max:100',
            'storage_instructions' => 'nullable|string|max:1000',
            'prescription_class' => ['nullable', Rule::in(array_keys(Product::PRESCRIPTION_CLASSES))],
            'unit_id' => 'nullable|integer|exists:units,id',
            'purchase_unit_id' => 'nullable|integer|exists:units,id',
            'selling_unit_id' => 'nullable|integer|exists:units,id',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'cost_price' => 'nullable|numeric|min:0|max:100000000000',
            'selling_price' => 'nullable|numeric|min:0|max:100000000000',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'min_stock' => 'nullable|integer|min:0',
            'max_stock' => 'nullable|integer|min:0',
        ]);
        foreach (['cost_price', 'selling_price', 'min_stock', 'max_stock'] as $f) {
            if (array_key_exists($f, $data) && $data[$f] === null) {
                unset($data[$f]);
            }
        }
        if (empty($data['outlet_id'])) {
            $data['outlet_id'] = $this->selectedOutlet($request);
        }

        return $data;
    }

    public function batches(Request $request)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $ids = $outletId ? [$outletId] : $this->outletIds();
        $query = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->with(['product:id,name,unit_id', 'outlet:id,name'])
            ->whereIn('outlet_id', $ids)
            ->orderBy('expiry_date');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('batch_number', 'like', "%{$s}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$s}%"));
            });
        }
        $batches = $query->paginate(25)->withQueryString();
        $products = Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']);
        $outlets = $this->outlets();

        return view('app.pharmacy.batches', compact('batches', 'products', 'outlets', 'outletId'));
    }

    public function batchStore(Request $request, BatchInventoryService $inventory)
    {
        $this->need('create-farmasi');
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'product_id' => 'required|integer|exists:products,id',
            'batch_number' => 'required|string|max:120',
            'expiry_date' => 'required|date|after_or_equal:today',
            'unit_cost' => 'required|numeric|min:0',
            'quantity' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $inventory->receiveBatch($data, (int) auth()->id());

        return redirect('/app/pharmacy/batches?outlet_id='.$data['outlet_id'])->with('success', 'Batch berhasil diterima.');
    }

    public function batchAdjust(Request $request, ProductBatch $batch, BatchInventoryService $inventory)
    {
        $this->need('edit-farmasi');
        if (! in_array((int) $batch->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $data = $request->validate([
            'action' => 'required|in:adjust,status',
            'quantity' => 'nullable|numeric',
            'status' => 'nullable|in:active,quarantined,recalled,expired,damaged',
            'reason' => 'nullable|string|max:1000',
        ]);
        if ($data['action'] === 'adjust') {
            if (! isset($data['quantity']) || (float) $data['quantity'] == 0.0) {
                return back()->withErrors(['quantity' => 'Jumlah penyesuaian wajib diisi.']);
            }
            $inventory->adjustBatch($batch, $data['quantity'], 'adjustment', $data['reason'] ?? null, (int) auth()->id());
        } else {
            if (empty($data['status'])) {
                return back()->withErrors(['status' => 'Status wajib dipilih.']);
            }
            $inventory->setStatus($batch, $data['status'], $data['reason'] ?? null, (int) auth()->id());
        }

        return redirect('/app/pharmacy/batches?outlet_id='.$batch->outlet_id)->with('success', 'Batch diperbarui.');
    }

    public function expiration(Request $request, PharmacyFinanceService $finance)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $thresholds = SystemSetting::pharmacyExpiryThresholds($outletId);
        $report = $outletId ? $finance->nearExpiry($outletId, $thresholds) : ['items' => [], 'buckets' => [], 'thresholds' => $thresholds];
        $expired = $outletId ? $finance->expiredLoss($outletId) : 0.0;

        return view('app.pharmacy.expiration', compact('report', 'expired', 'outletId', 'thresholds'));
    }

    public function prescriptions(Request $request)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $ids = $outletId ? [$outletId] : $this->outletIds();
        $prescriptions = Prescription::withoutGlobalScope(OutletScope::class)
            ->with(['items.product:id,name', 'verifier:id,name', 'outlet:id,name'])
            ->whereIn('outlet_id', $ids)
            ->latest()->paginate(20)->withQueryString();
        $products = Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'strength']);
        $outlets = $this->outlets();

        return view('app.pharmacy.prescriptions', compact('prescriptions', 'products', 'outlets', 'outletId'));
    }

    public function prescriptionStore(Request $request, PrescriptionService $service)
    {
        $this->need('create-farmasi');
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'patient_name' => 'required|string|max:255',
            'patient_age' => 'nullable|integer|min:0|max:150',
            'patient_gender' => 'nullable|string|max:20',
            'practitioner_name' => 'required|string|max:255',
            'practitioner_license_number' => 'nullable|string|max:100',
            'prescribed_date' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity_prescribed' => 'required|numeric|min:1',
            'items.*.dosage' => 'nullable|string|max:100',
            'items.*.frequency' => 'nullable|string|max:100',
            'items.*.duration' => 'nullable|string|max:100',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $data['items'] = array_values(array_filter($data['items'], fn ($i) => ! empty($i['product_id'])));
        $service->create($data, auth()->user());

        return redirect('/app/pharmacy/prescriptions?outlet_id='.$data['outlet_id'])->with('success', 'Resep dibuat (draft) dan siap diverifikasi apoteker.');
    }

    public function prescriptionVerify(Prescription $prescription, PrescriptionService $service)
    {
        if (! in_array((int) $prescription->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $service->verify($prescription, auth()->user());

        return back()->with('success', 'Resep diverifikasi.');
    }

    public function prescriptionReject(Request $request, Prescription $prescription, PrescriptionService $service)
    {
        if (! in_array((int) $prescription->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $service->reject($prescription, auth()->user(), $data['reason']);

        return back()->with('success', 'Resep ditolak.');
    }

    public function compounding(Request $request)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $ids = $outletId ? [$outletId] : $this->outletIds();
        $preparations = CompoundingPreparation::withoutGlobalScope(OutletScope::class)
            ->with(['ingredients.product:id,name', 'prescription:id,prescription_number,patient_name', 'outlet:id,name', 'verifier:id,name'])
            ->whereIn('outlet_id', $ids)->latest()->paginate(20)->withQueryString();
        $prescriptions = Prescription::withoutGlobalScope(OutletScope::class)
            ->whereIn('outlet_id', $ids)
            ->whereIn('status', ['verified', 'partially_dispensed'])
            ->latest()->limit(100)->get(['id', 'prescription_number', 'patient_name', 'outlet_id']);
        $products = Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'unit_id']);
        $units = Unit::orderBy('name')->get(['id', 'name']);
        $outlets = $this->outlets();

        return view('app.pharmacy.compounding', compact('preparations', 'prescriptions', 'products', 'units', 'outlets', 'outletId'));
    }

    public function compoundingStore(Request $request, CompoundingService $service)
    {
        $this->need('create-farmasi');
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'prescription_id' => 'required|integer|exists:prescriptions,id',
            'preparation_type' => 'required|in:'.implode(',', CompoundingService::TYPES),
            'name' => 'required|string|max:255',
            'quantity' => 'nullable|numeric|min:0.001',
            'unit_label' => 'nullable|string|max:60',
            'packaging_cost' => 'nullable|numeric|min:0',
            'service_fee' => 'nullable|numeric|min:0',
            'ingredients' => 'required|array|min:1',
            'ingredients.*.product_id' => 'required|integer|exists:products,id',
            'ingredients.*.unit_id' => 'nullable|integer|exists:units,id',
            'ingredients.*.quantity' => 'required|numeric|min:0.001',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $data['ingredients'] = array_values(array_filter($data['ingredients'], fn ($i) => ! empty($i['product_id'])));
        $service->create($data, auth()->user());

        return redirect('/app/pharmacy/compounding?outlet_id='.$data['outlet_id'])->with('success', 'Racikan dibuat (draft).');
    }

    public function compoundingVerify(CompoundingPreparation $preparation, CompoundingService $service)
    {
        if (! in_array((int) $preparation->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $service->verify($preparation, auth()->user());

        return back()->with('success', 'Racikan diverifikasi.');
    }

    public function compoundingDispense(CompoundingPreparation $preparation, CompoundingService $service)
    {
        if (! in_array((int) $preparation->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $service->dispense($preparation, auth()->user());

        return back()->with('success', 'Racikan diserahkan; stok bahan sudah dikonsumsi FEFO.');
    }

    public function compoundingLabel(CompoundingPreparation $preparation, CompoundingService $service)
    {
        $this->need('view-farmasi');
        if (! in_array((int) $preparation->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $label = $service->labelData($preparation);

        return view('app.pharmacy.compounding-label', compact('label', 'preparation'));
    }

    public function finance(Request $request, PharmacyFinanceService $finance)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $start = $request->input('start_date', now()->startOfMonth()->toDateString());
        $end = $request->input('end_date', now()->toDateString());
        $target = (float) $request->input('target_profit', 0);
        $summary = $outletId ? $finance->summary($outletId, $start, $end, $target) : [];
        $best = $outletId ? $finance->bestSellers($outletId, $start, $end, 10) : [];
        $slow = $outletId ? $finance->slowOrDeadStock($outletId, 30, false) : [];
        $dead = $outletId ? $finance->slowOrDeadStock($outletId, 90, true) : [];

        return view('app.pharmacy.finance', compact('summary', 'best', 'slow', 'dead', 'outletId', 'start', 'end', 'target'));
    }

    // ------------------------------------------------------------------
    // Pharmacy POS (kasir farmasi dengan resep + FEFO)
    // ------------------------------------------------------------------

    public function receipt(Request $request, int $id)
    {
        $order = Order::with(['orderItems.product', 'orderItems.productVariant', 'payments.paymentMethod', 'customer', 'outlet', 'user'])
            ->findOrFail($id);
        $user = auth()->user();
        if ($user && ! in_array($order->outlet_id, $user->getAccessibleOutletIds())) {
            abort(403, 'Tidak ada akses ke struk ini.');
        }
        $m = [];
        preg_match('/\[promo:(.*?)\]/', (string) $order->notes, $m);
        $orderData = [
            'order_number' => $order->order_number,
            'queue_number' => $order->queue_number,
            'created_at' => $order->created_at,
            'subtotal' => $order->subtotal,
            'discount_amount' => $order->discount_amount,
            'promo_name' => $m[1] ?? null,
            'tax_amount' => $order->tax_amount,
            'total_amount' => $order->total_amount,
            'remaining_amount' => $order->remaining_amount,
            'customer' => $order->customer ? ['name' => $order->customer->name] : null,
            'items' => $order->orderItems->map(fn ($i) => [
                'product' => ['name' => $i->product?->name],
                'variant' => $i->productVariant?->name,
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'subtotal' => $i->subtotal,
            ])->toArray(),
            'payments' => $order->payments->map(fn ($p) => [
                'amount' => $p->amount,
                'method' => $p->paymentMethod?->name ?? 'Bayar',
            ])->toArray(),
        ];

        return view('prints.receipt', [
            'order' => $orderData,
            'cashier' => $order->user?->name ?? '-',
            'outlet' => $order->outlet?->name ?? 'Outlet',
            'size' => in_array($request->query('size'), ['58', '80']) ? $request->query('size') : '80',
            'isReprint' => $request->boolean('reprint') || $request->query('reprint') === '1',
        ]);
    }

    public function pos(Request $request, PharmacyFinanceService $finance)
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('view-farmasi') || $user?->hasPermission('pos-access'), 403, 'Anda tidak memiliki akses POS farmasi.');
        $outletId = $this->selectedOutlet($request);
        $outlets = $this->outlets();

        $productsData = [];
        $rxData = [];
        if ($outletId) {
            $products = Product::with('unit')
                ->where('active', true)
                ->where(function ($q) use ($outletId) {
                    $q->where('outlet_id', $outletId)->orWhereNull('outlet_id');
                })
                ->orderBy('name')->limit(500)->get();

            $stockByProduct = ProductBatch::withoutGlobalScope(OutletScope::class)
                ->where('outlet_id', $outletId)
                ->where('status', ProductBatch::STATUS_ACTIVE)
                ->whereDate('expiry_date', '>=', today())
                ->selectRaw('product_id, SUM(quantity_available) as qty')
                ->groupBy('product_id')->pluck('qty', 'product_id');

            foreach ($products as $p) {
                $available = $p->batch_tracked
                    ? (float) ($stockByProduct[$p->id] ?? 0)
                    : (float) $p->current_stock;
                if ($available <= 0) {
                    continue;
                }
                $productsData[] = [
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
        }

        $paymentMethods = PaymentMethod::where('active', true)->orderBy('name')->get(['id', 'name']);
        $todayOrders = $outletId
            ? Order::withoutGlobalScope(OutletScope::class)
                ->where('outlet_id', $outletId)->whereDate('created_at', today())
                ->orderByDesc('id')->limit(10)->get(['id', 'order_number', 'total_amount', 'created_at'])
            : collect();

        return view('app.pharmacy.pos', compact('outletId', 'outlets', 'productsData', 'rxData', 'paymentMethods', 'todayOrders'));
    }

    public function posCheckout(Request $request, CheckoutService $checkout)
    {
        $user = auth()->user();
        abort_unless($user?->hasPermission('view-farmasi') || $user?->hasPermission('pos-access'), 403, 'Anda tidak memiliki akses POS farmasi.');

        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
            'paid_amount' => 'required|numeric|min:0|max:100000000000',
            'prescription_id' => 'nullable|integer|exists:prescriptions,id',
            'client_uuid' => 'nullable|string|max:100',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.unit_id' => 'nullable|integer|exists:units,id',
            'items.*.prescription_item_id' => 'nullable|integer|exists:prescription_items,id',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }

        $items = [];
        foreach ($data['items'] as $row) {
            $items[] = [
                'product_id' => (int) $row['product_id'],
                'quantity' => (int) $row['quantity'],
                'discount_percent' => 0,
                'unit_id' => isset($row['unit_id']) && $row['unit_id'] ? (int) $row['unit_id'] : null,
                'prescription_item_id' => isset($row['prescription_item_id']) && $row['prescription_item_id'] ? (int) $row['prescription_item_id'] : null,
            ];
        }
        $order = $checkout->checkout([
            'client_uuid' => $data['client_uuid'] ?? null,
            'outlet_id' => (int) $data['outlet_id'],
            'items' => $items,
            'prescription_id' => isset($data['prescription_id']) && $data['prescription_id'] ? (int) $data['prescription_id'] : null,
            'payments' => [['payment_method_id' => (int) $data['payment_method_id'], 'amount' => (float) $data['paid_amount']]],
            'use_tax' => false,
        ], (int) $user->id);

        return redirect('/app/orders/'.$order->id.'/receipt')->with('success', 'Transaksi farmasi berhasil: '.$order->order_number);
    }

    // ------------------------------------------------------------------
    // Inventory / Purchases / Returns / Reports / Branches / Settings
    // ------------------------------------------------------------------

    public function inventory(Request $request, PharmacyFinanceService $finance)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $rows = [];
        if ($outletId) {
            $products = Product::with('unit')
                ->where('active', true)
                ->where(function ($q) use ($outletId) {
                    $q->where('outlet_id', $outletId)->orWhereNull('outlet_id');
                })
                ->orderBy('name')->get();
            $batches = ProductBatch::withoutGlobalScope(OutletScope::class)
                ->where('outlet_id', $outletId)->get()->groupBy('product_id');
            foreach ($products as $p) {
                $list = $batches->get($p->id, collect());
                if (! $p->batch_tracked && $list->isEmpty()) {
                    continue;
                }
                $available = $list->filter(fn ($b) => $b->status === ProductBatch::STATUS_ACTIVE && ! $b->isExpired())->sum(fn ($b) => (float) $b->quantity_available);
                $quarantined = $list->sum(fn ($b) => (float) $b->quantity_quarantined);
                $expiredQty = $list->filter(fn ($b) => $b->isExpired() || $b->status === ProductBatch::STATUS_EXPIRED)->sum(fn ($b) => (float) $b->quantity_available);
                $expiredValue = $list->filter(fn ($b) => $b->isExpired() || $b->status === ProductBatch::STATUS_EXPIRED)->sum(fn ($b) => (float) $b->quantity_available * (float) $b->unit_cost);
                $valuation = $list->filter(fn ($b) => $b->status === ProductBatch::STATUS_ACTIVE && ! $b->isExpired())->sum(fn ($b) => (float) $b->quantity_available * (float) $b->unit_cost);
                if ($available <= 0 && $quarantined <= 0 && $expiredQty <= 0 && (int) $p->current_stock <= 0) {
                    continue;
                }
                $rows[] = [
                    'product' => $p, 'batches' => $list->count(), 'available' => $available,
                    'quarantined' => $quarantined, 'expired_qty' => $expiredQty,
                    'expired_value' => $expiredValue, 'valuation' => $valuation,
                ];
            }
        }
        $summary = $outletId ? $finance->summary($outletId, now()->startOfMonth()->toDateString(), now()->toDateString()) : [];

        return view('app.pharmacy.inventory', compact('outletId', 'rows', 'summary'));
    }

    public function purchases(Request $request)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $outlets = $this->outlets();
        $po = null;
        $poItems = [];
        $receipts = collect();
        $orders = collect();
        if ($outletId) {
            $orders = PurchaseOrder::withoutGlobalScope(OutletScope::class)
                ->with('supplier:id,name')
                ->where('outlet_id', $outletId)->latest()->limit(100)->get();
            $receipts = PurchaseReceipt::withoutGlobalScope(OutletScope::class)
                ->with(['purchaseOrder:id,po_number', 'items.batch:id,batch_number,expiry_date,quantity_available,status', 'user:id,name'])
                ->where('outlet_id', $outletId)->latest()->limit(100)->get();
            if ($request->filled('po_id')) {
                $po = PurchaseOrder::withoutGlobalScope(OutletScope::class)
                    ->with(['supplier:id,name', 'purchaseOrderItems.product:id,name'])
                    ->where('outlet_id', $outletId)->where('id', (int) $request->po_id)->first();
                if ($po) {
                    $received = PurchaseReceiptItem::query()
                        ->join('purchase_receipts', 'purchase_receipts.id', '=', 'purchase_receipt_items.purchase_receipt_id')
                        ->where('purchase_receipts.purchase_order_id', $po->id)
                        ->selectRaw('purchase_receipt_items.purchase_order_item_id, SUM(purchase_receipt_items.quantity) as qty')
                        ->groupBy('purchase_receipt_items.purchase_order_item_id')->pluck('qty', 'purchase_order_item_id');
                    foreach ($po->purchaseOrderItems as $item) {
                        $already = (float) ($received[$item->id] ?? 0);
                        $poItems[] = [
                            'item' => $item,
                            'received' => $already,
                            'remaining' => max(0, (float) $item->quantity - $already),
                        ];
                    }
                }
            }
        }

        return view('app.pharmacy.purchases', compact('outletId', 'outlets', 'orders', 'receipts', 'po', 'poItems'));
    }

    public function purchaseReceive(Request $request, PurchaseReceivingService $service)
    {
        $this->need('create-farmasi');
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'purchase_order_id' => 'required|integer|exists:purchase_orders,id',
            'idempotency_key' => 'nullable|string|max:100',
            'received_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|integer|exists:purchase_order_items,id',
            'items.*.batch_number' => 'nullable|string|max:120',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
        ]);
        if (! in_array((int) $data['outlet_id'], $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $po = PurchaseOrder::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', (int) $data['outlet_id'])
            ->where('id', (int) $data['purchase_order_id'])->first();
        if (! $po) {
            abort(404, 'PO tidak ditemukan di outlet ini.');
        }

        $rows = [];
        foreach ($data['items'] as $idx => $row) {
            if ((float) ($row['quantity'] ?? 0) <= 0) {
                continue;
            }
            if (empty($row['batch_number']) || empty($row['expiry_date'])) {
                throw ValidationException::withMessages([
                    "items.$idx.batch_number" => 'Nomor batch dan tanggal kedaluwarsa wajib diisi untuk kuantitas yang diterima.',
                ]);
            }
            $rows[] = [
                'purchase_order_item_id' => $row['purchase_order_item_id'],
                'batch_number' => $row['batch_number'],
                'expiry_date' => $row['expiry_date'],
                'quantity' => $row['quantity'],
                'unit_cost' => $row['unit_cost'] ?? null,
            ];
        }
        if (! $rows) {
            return back()->withErrors(['items' => 'Isi minimal satu baris penerimaan dengan kuantitas > 0.']);
        }

        $service->receive($po, [
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'received_date' => $data['received_date'] ?? null,
            'notes' => $data['notes'] ?? null,
            'items' => $rows,
        ], (int) auth()->id());

        return redirect('/app/pharmacy/purchases?outlet_id='.$data['outlet_id'])->with('success', 'Penerimaan barang dan batch berhasil disimpan.');
    }

    public function returns(Request $request)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $ids = $outletId ? [$outletId] : $this->outletIds();
        $returns = Retur::withoutGlobalScope(OutletScope::class)
            ->with(['order:id,order_number', 'user:id,name', 'returnItems.product:id,name', 'returnItems.batches.batch:id,batch_number'])
            ->whereIn('outlet_id', $ids)->latest()->paginate(20)->withQueryString();

        return view('app.pharmacy.returns', compact('returns', 'outletId'));
    }

    public function returnCreate(Request $request)
    {
        $this->need('create-farmasi');
        $outletId = $this->selectedOutlet($request);
        $order = null;
        $allocations = [];
        $refunded = [];
        if ($request->filled('order_id')) {
            $order = Order::with(['orderItems.product:id,name', 'orderItems.batchAllocations.batch:id,batch_number,expiry_date,unit_cost'])
                ->find((int) $request->order_id);
            if ($order) {
                if (! in_array((int) $order->outlet_id, $this->outletIds(), true)) {
                    abort(403, 'Akses ditolak untuk order outlet ini.');
                }
                $refunded = ReturnItem::whereHas('retur', fn ($q) => $q->where('order_id', $order->id)->where('status', 'completed'))
                    ->selectRaw('product_id, SUM(quantity) as qty')->groupBy('product_id')->pluck('qty', 'product_id')->all();
                foreach ($order->orderItems as $item) {
                    foreach ($item->batchAllocations as $alloc) {
                        $allocations[] = [
                            'order_item_id' => $item->id,
                            'product_id' => $item->product_id,
                            'product_name' => $item->product?->name,
                            'unit_price' => (float) $item->unit_price,
                            'batch_id' => $alloc->batch_id,
                            'batch_number' => $alloc->batch?->batch_number,
                            'expiry_date' => $alloc->batch?->expiry_date?->toDateString(),
                            'quantity' => (float) $alloc->quantity,
                            'refunded' => (float) ($refunded[$item->product_id] ?? 0),
                        ];
                    }
                    if ($item->batchAllocations->isEmpty()) {
                        $allocations[] = [
                            'order_item_id' => $item->id,
                            'product_id' => $item->product_id,
                            'product_name' => $item->product?->name,
                            'unit_price' => (float) $item->unit_price,
                            'batch_id' => null,
                            'batch_number' => null,
                            'expiry_date' => null,
                            'quantity' => (float) $item->quantity,
                            'refunded' => (float) ($refunded[$item->product_id] ?? 0),
                        ];
                    }
                }
            }
        }
        $orders = Order::withoutGlobalScope(OutletScope::class)
            ->whereIn('outlet_id', $outletId ? [(int) $outletId] : $this->outletIds())
            ->orderByDesc('id')->limit(200)->get(['id', 'order_number', 'outlet_id']);

        return view('app.pharmacy.return-form', compact('order', 'orders', 'allocations', 'outletId'));
    }

    public function returnStore(Request $request)
    {
        $this->need('create-farmasi');
        $data = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.batch_id' => 'nullable|integer|exists:product_batches,id',
            'items.*.disposition' => 'nullable|in:sellable,quarantine,damaged,destroyed',
        ]);
        $order = Order::withoutGlobalScope(OutletScope::class)->findOrFail((int) $data['order_id']);
        if (! in_array((int) $order->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk order outlet ini.');
        }
        $rows = [];
        foreach ($data['items'] as $idx => $row) {
            $qty = (int) ($row['quantity'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $batchId = ! empty($row['batch_id']) ? (int) $row['batch_id'] : null;
            if ($batchId) {
                $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->where('id', $batchId)->first();
                if (! $batch || (int) $batch->outlet_id !== (int) $order->outlet_id
                    || (int) $batch->product_id !== (int) $row['product_id']) {
                    throw ValidationException::withMessages(["items.$idx.batch_id" => 'Batch retur tidak valid untuk produk/order ini.']);
                }
            }
            $rows[] = [
                'product_id' => (int) $row['product_id'],
                'quantity' => $qty,
                'unit_price' => (float) ($row['unit_price'] ?? 0),
                'batch_id' => $batchId,
                'disposition' => $row['disposition'] ?? 'sellable',
            ];
        }
        if (! $rows) {
            return back()->withErrors(['items' => 'Isi minimal satu kuantitas retur > 0.']);
        }
        Retur::assertCumulativeQty($order, collect($rows)->map(fn ($r) => [
            'product_id' => $r['product_id'], 'quantity' => $r['quantity'],
        ])->all());

        $retur = DB::transaction(function () use ($rows, $order, $data) {
            $total = collect($rows)->sum(fn ($r) => $r['unit_price'] * $r['quantity']);
            $retur = Retur::create([
                'order_id' => $order->id,
                'outlet_id' => $order->outlet_id,
                'user_id' => auth()->id(),
                'type' => 'customer_return',
                'total_amount' => $total,
                'reason' => $data['reason'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($rows as $row) {
                $item = ReturnItem::create([
                    'return_id' => $retur->id,
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                    'disposition' => $row['disposition'],
                    'unit_price' => $row['unit_price'],
                    'subtotal' => $row['unit_price'] * $row['quantity'],
                ]);
                if ($row['batch_id']) {
                    $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->find($row['batch_id']);
                    ReturnItemBatch::create([
                        'return_item_id' => $item->id,
                        'batch_id' => $batch->id,
                        'quantity' => $row['quantity'],
                        'unit_cost' => $batch->unit_cost,
                        'disposition' => $row['disposition'],
                    ]);
                }
            }

            return $retur;
        });

        return redirect('/app/pharmacy/returns?outlet_id='.$order->outlet_id)->with('success', 'Retur '.$retur->return_number.' dibuat (pending).');
    }

    public function returnComplete(Retur $retur)
    {
        $this->need('create-farmasi');
        if (! in_array((int) $retur->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        if ($retur->status === 'completed') {
            return back()->with('success', 'Retur sudah selesai sebelumnya.');
        }
        if ($retur->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Hanya retur pending yang dapat diselesaikan.']);
        }
        $retur->update(['status' => 'completed']);

        return redirect('/app/pharmacy/returns?outlet_id='.$retur->outlet_id)->with('success', 'Retur selesai; batch/karantina diperbarui.');
    }

    public function reports(Request $request, PharmacyFinanceService $finance, PharmacyRegulatoryService $regulatory)
    {
        $this->need('view-farmasi');
        $outletId = $this->selectedOutlet($request);
        $start = $request->input('start_date', now()->startOfMonth()->toDateString());
        $end = $request->input('end_date', now()->toDateString());
        $summary = $outletId ? $finance->summary($outletId, $start, $end) : [];
        $best = $outletId ? $finance->bestSellers($outletId, $start, $end, 10) : [];
        $slow = $outletId ? $finance->slowOrDeadStock($outletId, 30, false) : [];
        $dead = $outletId ? $finance->slowOrDeadStock($outletId, 90, true) : [];
        $near = $outletId ? $finance->nearExpiry($outletId, SystemSetting::pharmacyExpiryThresholds($outletId)) : ['items' => [], 'thresholds' => []];
        $controlled = $outletId ? $regulatory->controlledReport($outletId, $start, $end) : ['summary' => [], 'purchases' => [], 'dispensing' => [], 'totals' => []];
        $profit = $outletId ? $finance->profitability($outletId, $start, $end) : ['by_medicine' => [], 'by_category' => []];

        return view('app.pharmacy.reports', compact('outletId', 'start', 'end', 'summary', 'best', 'slow', 'dead', 'near', 'controlled', 'profit'));
    }

    public function branches(Request $request, PharmacyFinanceService $finance)
    {
        $this->need('view-farmasi');
        $start = $request->input('start_date', now()->startOfMonth()->toDateString());
        $end = $request->input('end_date', now()->toDateString());
        $rows = $finance->branchComparison($this->outletIds(), $start, $end);
        $outlets = Outlet::whereIn('id', $this->outletIds())->get(['id', 'name'])->keyBy('id');

        return view('app.pharmacy.branches', compact('rows', 'outlets', 'start', 'end'));
    }

    public function settings()
    {
        $this->need('view-farmasi');
        $thresholds = SystemSetting::pharmacyExpiryThresholds();
        $validityDays = (int) (SystemSetting::getValue('pharmacy_prescription_validity_days', '0') ?: 0);

        return view('app.pharmacy.settings', compact('thresholds', 'validityDays'));
    }

    public function settingsUpdate(Request $request)
    {
        $this->need('edit-farmasi');
        $data = $request->validate([
            'thresholds' => 'required|string|max:100',
            'validity_days' => 'required|integer|min:0|max:365',
        ]);
        $parts = preg_split('/[\s,]+/', trim($data['thresholds']));
        $values = [];
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if (! ctype_digit((string) $part)) {
                throw ValidationException::withMessages(['thresholds' => 'Ambang hari harus berupa angka dipisah koma (contoh: 180,90,60,30,7).']);
            }
            $n = (int) $part;
            if ($n < 1 || $n > 3650) {
                throw ValidationException::withMessages(['thresholds' => 'Setiap ambang hari harus antara 1 dan 3650.']);
            }
            if (! in_array($n, $values, true)) {
                $values[] = $n;
            }
        }
        if (! $values) {
            throw ValidationException::withMessages(['thresholds' => 'Minimal satu ambang hari harus diisi.']);
        }
        rsort($values);
        SystemSetting::setValue('pharmacy_expiry_thresholds', implode(',', $values));
        SystemSetting::setValue('pharmacy_prescription_validity_days', (string) (int) $data['validity_days']);

        return redirect('/app/pharmacy/settings')->with('success', 'Pengaturan farmasi disimpan.');
    }

    public function prescriptionDocumentStore(Request $request, Prescription $prescription, PrescriptionService $service)
    {
        if (! in_array((int) $prescription->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $request->validate([
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $service->storeDocument($prescription, $request->file('document'), auth()->user());

        return back()->with('success', 'Dokumen resep berhasil diunggah ke penyimpanan privat.');
    }

    public function prescriptionDocumentDownload(Prescription $prescription, PrescriptionService $service)
    {
        $this->need('view-farmasi');
        if (! in_array((int) $prescription->outlet_id, $this->outletIds(), true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $payload = $service->documentPayload($prescription);

        return response($payload['content'], 200, [
            'Content-Type' => $payload['mime'],
            'Content-Disposition' => 'attachment; filename="'.addslashes($payload['name']).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
