<?php

namespace App\Services\Retail;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Data halaman bersama apotek: pelanggan, supplier, PO, toko. */
class PeopleData
{
    public static function customersList(Request $r): array
    {
        $q = trim((string) $r->query('q', ''));
        $query = Customer::query()
            ->withSum(['orders as spent_total' => fn ($o) => $o->where('order_status', 'completed')], 'total_amount')
            ->withCount(['orders as orders_count' => fn ($o) => $o->where('order_status', 'completed')])
            ->orderByDesc('id');
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%"));
        }
        $customers = $query->limit(48)->get();
        $totalCustomers = Customer::count();
        $repeatCount = Order::where('order_status', 'completed')->whereNotNull('customer_id')
            ->select('customer_id', DB::raw('COUNT(*) as c'))->groupBy('customer_id')
            ->havingRaw('COUNT(*) >= ?', [2])->get()->count();
        $repeatRate = $totalCustomers > 0 ? round($repeatCount / $totalCustomers * 100, 1) : 0;
        $avgLtv = (float) (Order::where('order_status', 'completed')->avg('total_amount') ?? 0);

        return compact('customers', 'q', 'totalCustomers', 'repeatRate', 'avgLtv') + ['loyaltyMembers' => 0];
    }

    public static function customerDetails(Request $r): array
    {
        $id = $r->query('id');
        $customer = Customer::find($id);
        abort_if(! $customer, 404);
        $orders = Order::where('customer_id', $customer->id)->with('outlet')
            ->orderByDesc('id')->limit(10)->get();
        $totalSpent = (float) Order::where('customer_id', $customer->id)
            ->where('order_status', 'completed')->sum('total_amount');
        $ordersCount = Order::where('customer_id', $customer->id)
            ->where('order_status', 'completed')->count();
        $prescriptions = \App\Models\Prescription::withoutGlobalScope(\App\Scopes\OutletScope::class)
            ->where('customer_id', $customer->id)->latest('id')->limit(10)->get();

        return [
            'customer' => $customer, 'orders' => $orders,
            'totalSpent' => $totalSpent, 'ordersCount' => $ordersCount,
            'prescriptions' => $prescriptions,
            'pointsEarned' => 0, 'pointsRedeemed' => 0, 'loyaltyHistory' => collect(),
        ];
    }

    public static function customerCreateForm(Request $r): array
    {
        return ['groups' => collect()];
    }

    public static function customerEditForm(Request $r): array
    {
        $customer = Customer::find($r->query('id'));
        abort_if(! $customer, 404);

        return ['customer' => $customer, 'groups' => collect()];
    }

    public static function supplierForm(Request $r): array
    {
        $supplier = $r->query('id') ? Supplier::find($r->query('id')) : new Supplier(['active' => true]);
        abort_if($r->query('id') && ! $supplier, 404);

        return compact('supplier');
    }

    public static function storesList(Request $r): array
    {
        $start = now()->startOfMonth();
        $outlets = Outlet::where('active', true)->orderBy('name')->get();
        $revMap = Order::where('order_status', 'completed')->where('created_at', '>=', $start)
            ->select('outlet_id', DB::raw('SUM(total_amount) as s'), DB::raw('COUNT(*) as c'))
            ->groupBy('outlet_id')->get()->keyBy('outlet_id');
        $stores = $outlets->map(fn ($o) => [
            'outlet' => $o,
            'revenue' => (float) ($revMap[$o->id]->s ?? 0),
            'trx' => (int) ($revMap[$o->id]->c ?? 0),
            'target' => 0.0,
        ]);
        $totalRevenue = $stores->sum('revenue');
        $totalTrx = $stores->sum('trx');

        return compact('stores', 'totalRevenue', 'totalTrx') + ['year' => now()->year, 'month' => now()->month];
    }

    public static function purchaseOrders(Request $r): array
    {
        $pos = PurchaseOrder::with(['supplier', 'outlet'])->orderByDesc('id')->limit(50)->get();
        $statusSummary = PurchaseOrder::select('status', DB::raw('COUNT(*) as c'))
            ->groupBy('status')->pluck('c', 'status');

        return compact('pos', 'statusSummary');
    }

    public static function purchaseOrderDetails(Request $r): array
    {
        $po = PurchaseOrder::with(['supplier', 'outlet', 'user', 'purchaseOrderItems.product'])->find($r->query('id'));
        abort_if(! $po, 404);
        $steps = ['draft', 'ordered', 'received'];
        $currentStep = array_search($po->status, $steps, true);
        if ($currentStep === false) {
            $currentStep = in_array($po->status, ['cancelled', 'partially_received'], true) ? count($steps) - 1 : 0;
        }

        return compact('po', 'steps', 'currentStep');
    }

    public static function purchaseCreateForm(Request $r): array
    {
        $suppliers = Supplier::where('active', true)->orderBy('name')->get();
        $products = Product::orderBy('name')->limit(200)->get(['id', 'name', 'sku', 'cost_price', 'selling_price']);

        return compact('suppliers', 'products');
    }

    public static function suppliersList(Request $r): array
    {
        $suppliers = Supplier::withCount('purchaseOrders')
            ->withSum(['payables as payables_total'], 'total_amount')
            ->withSum(['payables as payables_paid'], 'paid_amount')
            ->orderBy('name')->get();
        $totalDebt = (float) SupplierPayable::where('status', '!=', 'paid')
            ->sum(DB::raw('total_amount - paid_amount'));

        return compact('suppliers', 'totalDebt') + ['latestRatings' => collect()];
    }

    public static function supplierDetails(Request $r): array
    {
        $supplier = Supplier::find($r->query('id'));
        abort_if(! $supplier, 404);
        $pos = PurchaseOrder::where('supplier_id', $supplier->id)->orderByDesc('id')->limit(10)->get();
        $poCount = PurchaseOrder::where('supplier_id', $supplier->id)->count();
        $poTotal = (float) PurchaseOrder::where('supplier_id', $supplier->id)->sum('total_amount');
        $payables = SupplierPayable::where('supplier_id', $supplier->id)
            ->with('purchaseOrder')->orderByDesc('id')->limit(20)->get();
        $debt = (float) SupplierPayable::where('supplier_id', $supplier->id)
            ->where('status', '!=', 'paid')->sum(DB::raw('total_amount - paid_amount'));

        return compact('supplier', 'pos', 'poCount', 'poTotal', 'payables', 'debt')
            + ['contracts' => collect(), 'ratings' => collect()];
    }
}
