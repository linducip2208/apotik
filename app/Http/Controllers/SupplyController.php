<?php

namespace App\Http\Controllers;

use App\Models\AssemblyOrder;
use App\Models\BinLocation;
use App\Models\Consignment;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\RawMaterial;
use App\Models\SerialNumber;
use App\Models\Supplier;
use App\Models\SupplierContract;
use App\Models\SupplierRating;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CRUD Tillora untuk modul Supply/Pembelian: permintaan pembelian,
 * kontrak supplier, rating supplier, konsinyasi. Gate: *-pembelian.
 * Inventori produksi (bahan baku, perakitan, bin, seri, konversi)
 * menyusul di controller yang sama dengan gate *-inventori.
 */
class SupplyController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses.');
    }

    private function outlets()
    {
        return Outlet::where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    // ── Permintaan pembelian ──────────────────────────────────────

    public function prCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-pr-form', [
            'pr' => new PurchaseRequisition(['status' => 'draft', 'date_needed' => now()->addDays(3)]),
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'current_stock']),
        ]);
    }

    private function prData(Request $request): array
    {
        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'date_needed' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1|max:999999',
            'items.*.reason' => 'nullable|string|max:255',
        ]);

        $items = collect($data['items'])
            ->filter(fn ($r) => ! empty($r['product_id']) && (float) ($r['quantity'] ?? 0) > 0)
            ->values();
        abort_if($items->isEmpty(), 422, 'Minimal 1 baris barang yang valid.');

        return [
            'header' => [
                'outlet_id' => $data['outlet_id'],
                'date_needed' => $data['date_needed'],
                'notes' => $data['notes'] ?? null,
            ],
            'items' => $items->map(fn ($r) => [
                'product_id' => (int) $r['product_id'],
                'quantity' => (float) $r['quantity'],
                'reason' => $r['reason'] ?? null,
            ])->all(),
        ];
    }

    public function prStore(Request $request)
    {
        $this->need('create-pembelian');
        $data = $this->prData($request);

        DB::transaction(function () use ($data) {
            $pr = PurchaseRequisition::create($data['header'] + [
                'pr_number' => PurchaseRequisition::generateNumber(),
                'requested_by' => auth()->id(),
                'status' => 'draft',
            ]);
            foreach ($data['items'] as $row) {
                $stock = Product::whereKey($row['product_id'])->value('current_stock') ?? 0;
                $pr->items()->create($row + ['current_stock_snapshot' => $stock]);
            }
        });

        return redirect('/app/purchase-requisitions')->with('success', 'Permintaan pembelian dibuat (draft).');
    }

    public function prSubmit(PurchaseRequisition $requisition)
    {
        $this->need('edit-pembelian');
        abort_if($requisition->status !== 'draft', 422, 'Hanya PR draft yang bisa diajukan.');

        $requisition->update(['status' => 'submitted', 'submitted_at' => now()]);

        return redirect('/app/purchase-requisitions')->with('success', "PR {$requisition->pr_number} diajukan.");
    }

    public function prDestroy(PurchaseRequisition $requisition)
    {
        $this->need('delete-pembelian');
        abort_if($requisition->status !== 'draft', 422, 'Hanya PR draft yang bisa dihapus.');

        DB::transaction(function () use ($requisition) {
            $requisition->items()->delete();
            $requisition->delete();
        });

        return redirect('/app/purchase-requisitions')->with('success', 'PR draft dihapus.');
    }

    // ── Kontrak supplier ──────────────────────────────────────────

    public function contractCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-contract-form', [
            'contract' => new SupplierContract(['status' => 'active', 'payment_terms' => 'Net 30']),
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function contractData(Request $request): array
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'value' => 'required|numeric|min:0',
            'terms' => 'nullable|string|max:2000',
            'payment_terms' => 'required|in:Net 30,COD,Net 15,Net 60',
            'status' => 'required|in:active,expired,terminated',
        ]);

        return $data;
    }

    public function contractStore(Request $request)
    {
        $this->need('create-pembelian');
        $data = $this->contractData($request);

        $ct = SupplierContract::create($data + [
            'contract_number' => 'CTR-' . now()->format('Ymd') . '-' . str_pad((string) (SupplierContract::whereDate('created_at', today())->count() + 1), 4, '0', STR_PAD_LEFT),
        ]);

        return redirect('/app/supplier-contracts')->with('success', "Kontrak {$ct->contract_number} dibuat.");
    }

    public function contractEdit(SupplierContract $contract)
    {
        $this->need('edit-pembelian');

        return view('app.pages.supply-contract-form', [
            'contract' => $contract,
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function contractUpdate(Request $request, SupplierContract $contract)
    {
        $this->need('edit-pembelian');

        $contract->update($this->contractData($request));

        return redirect('/app/supplier-contracts')->with('success', 'Kontrak disimpan.');
    }

    public function contractDestroy(SupplierContract $contract)
    {
        $this->need('delete-pembelian');
        $contract->delete();

        return redirect('/app/supplier-contracts')->with('success', 'Kontrak dihapus.');
    }

    // ── Rating supplier ───────────────────────────────────────────

    public function ratingCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-rating-form', [
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'orders' => PurchaseOrder::orderByDesc('id')->limit(200)->get(['id', 'po_number']),
        ]);
    }

    public function ratingStore(Request $request)
    {
        $this->need('create-pembelian');

        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'on_time' => 'required|integer|min:1|max:5',
            'quality' => 'required|integer|min:1|max:5',
            'price_competitiveness' => 'required|integer|min:1|max:5',
            'communication' => 'required|integer|min:1|max:5',
            'notes' => 'nullable|string|max:1000',
        ]);

        SupplierRating::create($data);

        return redirect('/app/supplier-ratings')->with('success', 'Penilaian supplier disimpan.');
    }

    public function ratingDestroy(SupplierRating $rating)
    {
        $this->need('delete-pembelian');
        $rating->delete();

        return redirect('/app/supplier-ratings')->with('success', 'Penilaian dihapus.');
    }

    // ── Konsinyasi ────────────────────────────────────────────────

    public function consignmentCreate()
    {
        $this->need('create-pembelian');

        return view('app.pages.supply-consignment-form', [
            'consignment' => new Consignment(['status' => 'active', 'start_date' => now()]),
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    private function consignmentData(Request $request): array
    {
        return $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'product_id' => 'required|exists:products,id',
            'outlet_id' => 'required|exists:outlets,id',
            'quantity' => 'required|integer|min:1|max:999999',
            'unit_price' => 'required|numeric|min:0',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'start_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);
    }

    public function consignmentStore(Request $request)
    {
        $this->need('create-pembelian');
        $data = $this->consignmentData($request);

        $c = Consignment::create($data + [
            'consignment_number' => 'KS-' . now()->format('Ymd') . '-' . str_pad((string) (Consignment::whereDate('created_at', today())->count() + 1), 4, '0', STR_PAD_LEFT),
            'sold_quantity' => 0,
            'status' => 'active',
        ]);

        return redirect('/app/consignments')->with('success', "Konsinyasi {$c->consignment_number} dibuat.");
    }

    public function consignmentEdit(Consignment $consignment)
    {
        $this->need('edit-pembelian');
        abort_if($consignment->status !== 'active', 422, 'Hanya konsinyasi aktif yang bisa diubah.');

        return view('app.pages.supply-consignment-form', [
            'consignment' => $consignment,
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    public function consignmentUpdate(Request $request, Consignment $consignment)
    {
        $this->need('edit-pembelian');
        abort_if($consignment->status !== 'active', 422, 'Hanya konsinyasi aktif yang bisa diubah.');

        $consignment->update($this->consignmentData($request));

        return redirect('/app/consignments')->with('success', 'Konsinyasi disimpan.');
    }

    public function consignmentDestroy(Consignment $consignment)
    {
        $this->need('delete-pembelian');
        abort_if($consignment->sold_quantity > 0, 422, 'Konsinyasi yang sudah ada penjualan tidak bisa dihapus.');
        $consignment->delete();

        return redirect('/app/consignments')->with('success', 'Konsinyasi dihapus.');
    }

    // ── Bahan baku ────────────────────────────────────────────────

    public function materialCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-material-form', [
            'material' => new RawMaterial(['active' => true]),
            'outlets' => $this->outlets(),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function materialData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:raw_materials,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'outlet_id' => 'required|exists:outlets,id',
            'unit_id' => 'required|exists:units,id',
            'cost_per_unit' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'active' => 'nullable|boolean',
        ]);
        $data['min_stock'] = $data['min_stock'] ?? 0;
        $data['active'] = $request->boolean('active', true);

        return $data;
    }

    public function materialStore(Request $request)
    {
        $this->need('create-inventori');

        RawMaterial::create($this->materialData($request));

        return redirect('/app/raw-materials')->with('success', 'Bahan baku dibuat.');
    }

    public function materialEdit(RawMaterial $material)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-material-form', [
            'material' => $material,
            'outlets' => $this->outlets(),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function materialUpdate(Request $request, RawMaterial $material)
    {
        $this->need('edit-inventori');

        $material->update($this->materialData($request, $material->id));

        return redirect('/app/raw-materials')->with('success', 'Bahan baku disimpan.');
    }

    public function materialDestroy(RawMaterial $material)
    {
        $this->need('delete-inventori');
        if ($material->recipeItems()->exists()) {
            return back()->withErrors(['material' => 'Bahan dipakai di resep — tidak bisa dihapus.']);
        }
        $material->delete();

        return redirect('/app/raw-materials')->with('success', 'Bahan baku dihapus.');
    }

    // ── Perakitan ─────────────────────────────────────────────────

    public function assemblyCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-assembly-form', [
            'assembly' => new AssemblyOrder(['status' => 'draft']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
            'materials' => RawMaterial::where('active', true)->orderBy('name')->get(['id', 'name', 'unit_id']),
        ]);
    }

    public function assemblyStore(Request $request)
    {
        $this->need('create-inventori');

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'outlet_id' => 'required|exists:outlets,id',
            'quantity' => 'required|integer|min:1|max:999999',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.raw_material_id' => 'required|exists:raw_materials,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($data) {
            $asm = AssemblyOrder::create([
                'assembly_number' => AssemblyOrder::generateAssemblyNumber(),
                'product_id' => $data['product_id'],
                'outlet_id' => $data['outlet_id'],
                'user_id' => auth()->id(),
                'quantity' => $data['quantity'],
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $row) {
                $asm->items()->create([
                    'raw_material_id' => $row['raw_material_id'],
                    'quantity' => $row['quantity'],
                ]);
            }
        });

        return redirect('/app/assembly-orders')->with('success', 'Assembly order dibuat (draft).');
    }

    public function assemblyDestroy(AssemblyOrder $assembly)
    {
        $this->need('delete-inventori');
        abort_if($assembly->status !== 'draft', 422, 'Hanya assembly draft yang bisa dihapus.');

        DB::transaction(function () use ($assembly) {
            $assembly->items()->delete();
            $assembly->delete();
        });

        return redirect('/app/assembly-orders')->with('success', 'Assembly draft dihapus.');
    }

    public const BIN_ZONES = ['Depan', 'Belakang', 'Atas', 'Gudang'];

    // ── Lokasi bin ────────────────────────────────────────────────

    public function binCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-bin-form', [
            'bin' => new BinLocation(['active' => true]),
            'outlets' => $this->outlets(),
        ]);
    }

    private function binData(Request $request, mixed $ignoreId = null): array
    {
        $data = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'code' => 'required|string|max:50|unique:bin_locations,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'name' => 'required|string|max:200',
            'zone' => 'required|in:' . implode(',', self::BIN_ZONES),
            'active' => 'nullable|boolean',
        ]);
        $data['active'] = $request->boolean('active', true);

        return $data;
    }

    public function binStore(Request $request)
    {
        $this->need('create-inventori');

        BinLocation::create($this->binData($request));

        return redirect('/app/bin-locations')->with('success', 'Lokasi bin dibuat.');
    }

    public function binEdit(BinLocation $bin)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-bin-form', [
            'bin' => $bin,
            'outlets' => $this->outlets(),
        ]);
    }

    public function binUpdate(Request $request, BinLocation $bin)
    {
        $this->need('edit-inventori');

        $bin->update($this->binData($request, $bin->id));

        return redirect('/app/bin-locations')->with('success', 'Lokasi bin disimpan.');
    }

    public function binDestroy(BinLocation $bin)
    {
        $this->need('delete-inventori');
        if ($bin->products()->exists()) {
            return back()->withErrors(['bin' => "Bin dipakai {$bin->products()->count()} produk — pindahkan dulu."]);
        }
        $bin->delete();

        return redirect('/app/bin-locations')->with('success', 'Lokasi bin dihapus.');
    }

    public const SERIAL_STATUSES = ['in_stock', 'sold', 'returned', 'defective'];

    // ── Nomor seri / IMEI ─────────────────────────────────────────

    public function serialCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-serial-form', [
            'serial' => new SerialNumber(['status' => 'in_stock']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    private function serialData(Request $request, mixed $ignoreId = null): array
    {
        return $request->validate([
            'product_id' => 'required|exists:products,id',
            'outlet_id' => 'nullable|exists:outlets,id',
            'serial_number' => 'required|string|max:100|unique:serial_numbers,serial_number' . ($ignoreId ? ',' . $ignoreId : ''),
            'status' => 'required|in:' . implode(',', self::SERIAL_STATUSES),
            'warranty_expires_at' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);
    }

    public function serialStore(Request $request)
    {
        $this->need('create-inventori');

        SerialNumber::create($this->serialData($request));

        return redirect('/app/serial-numbers')->with('success', 'Nomor seri didaftarkan.');
    }

    public function serialEdit(SerialNumber $serial)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-serial-form', [
            'serial' => $serial,
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    public function serialUpdate(Request $request, SerialNumber $serial)
    {
        $this->need('edit-inventori');

        $serial->update($this->serialData($request, $serial->id));

        return redirect('/app/serial-numbers')->with('success', 'Nomor seri disimpan.');
    }

    public function serialDestroy(SerialNumber $serial)
    {
        $this->need('delete-inventori');
        $serial->delete();

        return redirect('/app/serial-numbers')->with('success', 'Nomor seri dihapus.');
    }

    // ── Konversi satuan ───────────────────────────────────────────

    public function conversionCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-conversion-form', [
            'conversion' => new UnitConversion(['conversion_rate' => 1]),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'code']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    private function conversionData(Request $request): array
    {
        $data = $request->validate([
            'from_unit_id' => 'required|exists:units,id|different:to_unit_id',
            'to_unit_id' => 'required|exists:units,id',
            'conversion_rate' => 'required|numeric|min:0.0001',
            'product_id' => 'nullable|exists:products,id',
        ]);

        return $data;
    }

    public function conversionStore(Request $request)
    {
        $this->need('create-inventori');

        UnitConversion::create($this->conversionData($request));

        return redirect('/app/unit-conversions')->with('success', 'Konversi satuan dibuat.');
    }

    public function conversionEdit(UnitConversion $conversion)
    {
        $this->need('edit-inventori');

        return view('app.pages.supply-conversion-form', [
            'conversion' => $conversion,
            'units' => Unit::orderBy('name')->get(['id', 'name', 'code']),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
        ]);
    }

    public function conversionUpdate(Request $request, UnitConversion $conversion)
    {
        $this->need('edit-inventori');

        $conversion->update($this->conversionData($request));

        return redirect('/app/unit-conversions')->with('success', 'Konversi disimpan.');
    }

    public function conversionDestroy(UnitConversion $conversion)
    {
        $this->need('delete-inventori');
        $conversion->delete();

        return redirect('/app/unit-conversions')->with('success', 'Konversi dihapus.');
    }
}
