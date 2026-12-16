<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;

/** Aksi simpan halaman data bersama: pelanggan, supplier, PO. */
class RetailStoreController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless((bool) auth()->user()?->hasPermission($perm), 403, 'Anda tidak memiliki akses untuk aksi ini.');
    }

    public function storeCustomer(Request $request)
    {
        $this->need('create-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255|unique:customers,email',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:L,P',
            'allergies' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
        ]);

        $v['patient_code'] = 'PAS-'.now()->format('ymd').'-'.strtoupper(substr(uniqid(), -5));
        $customer = Customer::create($v);

        return redirect('/app/customer-details?id='.$customer->id)->with('success', 'Pelanggan "'.$customer->name.'" berhasil didaftarkan.');
    }

    public function customerUpdate(Request $request, Customer $customer)
    {
        $this->need('edit-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255|unique:customers,email,'.$customer->id,
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:L,P',
            'allergies' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'active' => 'nullable|boolean',
        ]);
        $v['active'] = $request->boolean('active', true);

        $customer->update($v);

        return redirect('/app/customer-details?id='.$customer->id)->with('success', 'Pelanggan "'.$customer->name.'" berhasil diperbarui.');
    }

    public function customerDestroy(Customer $customer)
    {
        $this->need('delete-master-data');

        if ($customer->orders()->exists()) {
            return back()->withErrors(['customer' => 'Pelanggan sudah punya transaksi; nonaktifkan saja.']);
        }
        $name = $customer->name;
        $customer->delete();

        return redirect('/app/customers-list')->with('success', 'Pelanggan "'.$name.'" dihapus.');
    }

    public function supplierStore(Request $request)
    {
        $this->need('create-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'active' => 'nullable|boolean',
        ]);
        $v['active'] = $request->boolean('active', true);
        $supplier = Supplier::create($v);

        return redirect('/app/supplier-details?id='.$supplier->id)->with('success', 'Supplier "'.$supplier->name.'" berhasil ditambahkan.');
    }

    public function supplierUpdate(Request $request, Supplier $supplier)
    {
        $this->need('edit-master-data');
        $request->merge(['email' => $request->input('email') ?: null]);

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'active' => 'nullable|boolean',
        ]);
        $v['active'] = $request->boolean('active', true);
        $supplier->update($v);

        return redirect('/app/supplier-details?id='.$supplier->id)->with('success', 'Supplier "'.$supplier->name.'" berhasil diperbarui.');
    }

    public function supplierDestroy(Supplier $supplier)
    {
        $this->need('delete-master-data');

        if ($supplier->purchaseOrders()->exists() || $supplier->payables()->exists()) {
            return back()->withErrors(['supplier' => 'Supplier sudah punya order/hutang; nonaktifkan saja.']);
        }
        $name = $supplier->name;
        $supplier->delete();

        return redirect('/app/suppliers-list')->with('success', 'Supplier "'.$name.'" dihapus.');
    }

    public function storePurchaseOrder(Request $request)
    {
        $this->need('create-pembelian');
        $v = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $total = collect($v['items'])->sum(fn ($i) => $i['quantity'] * $i['unit_price']);
        $po = PurchaseOrder::create([
            'po_number' => PurchaseOrder::generateNumber(),
            'supplier_id' => $v['supplier_id'],
            'outlet_id' => $this->defaultOutletId(),
            'user_id' => auth()->id(),
            'total_amount' => $total,
            'status' => 'draft',
            'notes' => $v['notes'] ?? null,
        ]);
        foreach ($v['items'] as $i) {
            $po->purchaseOrderItems()->create([
                'product_id' => $i['product_id'],
                'quantity' => $i['quantity'],
                'unit_price' => $i['unit_price'],
                'subtotal' => $i['quantity'] * $i['unit_price'],
            ]);
        }

        return redirect('/app/purchase-order-details?id='.$po->id)->with('success', 'PO '.$po->po_number.' berhasil dibuat.');
    }
}
