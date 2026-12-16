<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Scopes\OutletScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Retur supplier (batch-aware) untuk pengadaan farmasi. */
class SalesController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses.');
    }

    private function outlets()
    {
        return Outlet::where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    public function supplierReturnCreate()
    {
        $this->need('create-pembelian');

        $outletIds = $this->outlets()->pluck('id')->all();
        $batches = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->whereIn('outlet_id', $outletIds)
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today())
            ->where('quantity_available', '>', 0)
            ->orderBy('expiry_date')
            ->get(['id', 'outlet_id', 'product_id', 'batch_number', 'expiry_date', 'quantity_available'])
            ->groupBy('product_id');

        return view('app.pages.sales-supplier-return-form', [
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'orders' => PurchaseOrder::orderByDesc('id')->limit(200)->get(['id', 'po_number', 'outlet_id']),
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name']),
            'batchesByProduct' => $batches,
        ]);
    }

    public function supplierReturnStore(Request $request)
    {
        $this->need('create-pembelian');

        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',
            'outlet_id' => 'required|exists:outlets,id',
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.batch_id' => 'nullable|integer|exists:product_batches,id',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        foreach ($data['items'] as $idx => $row) {
            if (! empty($row['batch_id'])) {
                $batch = ProductBatch::withoutGlobalScope(OutletScope::class)
                    ->where('id', (int) $row['batch_id'])->first();
                if (! $batch || (int) $batch->outlet_id !== (int) $data['outlet_id']
                    || (int) $batch->product_id !== (int) $row['product_id']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "items.$idx.batch_id" => 'Batch retur supplier tidak valid untuk produk/outlet ini.',
                    ]);
                }
            }
        }

        $retur = DB::transaction(function () use ($data) {
            $total = collect($data['items'])->sum(fn ($i) => $i['unit_price'] * $i['quantity']);
            $retur = SupplierReturn::create([
                'return_number' => SupplierReturn::generateNumber(),
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'outlet_id' => $data['outlet_id'],
                'user_id' => auth()->id(),
                'total_amount' => $total,
                'status' => 'draft',
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $i) {
                $retur->items()->create([
                    'product_id' => $i['product_id'],
                    'batch_id' => $i['batch_id'] ?? null,
                    'quantity' => $i['quantity'],
                    'unit_price' => $i['unit_price'],
                    'subtotal' => $i['unit_price'] * $i['quantity'],
                ]);
            }

            return $retur;
        });

        return redirect('/app/pharmacy/purchases?outlet_id='.$data['outlet_id'])
            ->with('success', "Retur supplier {$retur->return_number} dibuat (draft).");
    }

    public function supplierReturnReceive(SupplierReturn $retur)
    {
        $this->need('edit-pembelian');
        $retur->markReceived();

        return redirect('/app/pharmacy/purchases?outlet_id='.$retur->outlet_id)
            ->with('success', "Retur {$retur->return_number} diterima (stok berkurang).");
    }

    public function supplierReturnDestroy(SupplierReturn $retur)
    {
        $this->need('delete-pembelian');
        abort_if($retur->status !== 'draft', 422, 'Hanya retur draft yang bisa dihapus.');

        DB::transaction(function () use ($retur) {
            $retur->items()->delete();
            $retur->delete();
        });

        return redirect('/app/pharmacy/purchases?outlet_id='.$retur->outlet_id)
            ->with('success', 'Retur draft dihapus.');
    }
}
