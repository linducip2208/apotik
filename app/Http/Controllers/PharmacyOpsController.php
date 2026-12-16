<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\PayablePayment;
use App\Models\PharmacyStockOpname;
use App\Models\PharmacyStockOpnameItem;
use App\Models\ProductBatch;
use App\Models\SupplierPayable;
use App\Scopes\OutletScope;
use App\Services\Pharmacy\BatchInventoryService;
use App\Services\Pharmacy\Decimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PharmacyOpsController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm) || auth()->user()?->hasPermission('*'), 403, 'Anda tidak memiliki akses modul ini.');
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

        return $oid;
    }

    // ── Pengeluaran ─────────────────────────────────────────────────

    public function expenses(Request $request)
    {
        $this->need('view-finance');
        $outletId = $this->selectedOutletId($request);
        $query = Expense::with(['outlet', 'user'])->where('outlet_id', $outletId)->latest('expense_date')->latest('id');
        $expenses = $query->paginate(20)->withQueryString();
        $monthTotal = (float) Expense::where('outlet_id', $outletId)->whereBetween('expense_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount');
        $outlets = auth()->user()->accessibleOutlets()->get(['id', 'name']);

        return view('app.pharmacy.expenses', compact('expenses', 'outletId', 'outlets', 'monthTotal'));
    }

    public function expenseStore(Request $request)
    {
        $this->need('create-finance');
        $data = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'expense_date' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        abort_unless(in_array((int) $data['outlet_id'], $this->outletIds(), true), 403);
        Expense::create([
            'outlet_id' => $data['outlet_id'],
            'user_id' => auth()->id(),
            'category' => $data['category'],
            'amount' => $data['amount'],
            'description' => $data['description'] ?? null,
            'expense_date' => $data['expense_date'] ?? now()->toDateString(),
            'reference_number' => $data['reference_number'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect('/app/pharmacy/expenses?outlet_id='.$data['outlet_id'])->with('success', 'Pengeluaran dicatat dan jurnal otomatis dibuat.');
    }

    public function expenseDestroy(Expense $expense)
    {
        $this->need('delete-finance');
        abort_unless(in_array((int) $expense->outlet_id, $this->outletIds(), true), 403);
        $expense->delete();

        return back()->with('success', 'Pengeluaran dihapus.');
    }

    // ── Akun & Jurnal ───────────────────────────────────────────────

    public function accounts()
    {
        $this->need('view-finance');
        $accounts = Account::orderBy('code')->get();

        return view('app.pharmacy.accounts', compact('accounts'));
    }

    public function journals(Request $request)
    {
        $this->need('view-finance');
        $query = JournalEntry::with(['items.account', 'creator'])->latest('journal_date')->latest('id');
        if ($request->filled('q')) {
            $needle = trim((string) $request->q);
            $query->where(fn ($q) => $q->where('journal_number', 'like', "%{$needle}%")->orWhere('description', 'like', "%{$needle}%"));
        }
        $journals = $query->paginate(25)->withQueryString();

        return view('app.pharmacy.journals', compact('journals'));
    }

    // ── Hutang supplier ─────────────────────────────────────────────

    public function payables(Request $request)
    {
        $this->need('view-pembelian');
        $query = SupplierPayable::with(['supplier', 'purchaseOrder'])->latest('id');
        if (! auth()->user()->hasPermission('*')) {
            $ids = $this->outletIds();
            $query->whereHas('purchaseOrder', fn ($q) => $q->whereIn('outlet_id', $ids));
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->status);
        }
        $payables = $query->paginate(20)->withQueryString();
        $totalRemaining = (float) SupplierPayable::where('status', '!=', 'paid')->sum(DB::raw('total_amount - paid_amount'));

        return view('app.pharmacy.payables', compact('payables', 'totalRemaining'));
    }

    public function payablePay(Request $request, SupplierPayable $supplierPayable)
    {
        $this->need('create-pembelian');
        $poOutlet = $supplierPayable->purchaseOrder?->outlet_id;
        abort_unless(auth()->user()->hasPermission('*') || ($poOutlet && in_array((int) $poOutlet, $this->outletIds(), true)), 403, 'Akses ditolak untuk outlet ini.');
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $remaining = (float) $supplierPayable->total_amount - (float) $supplierPayable->paid_amount;
        if ((float) $data['amount'] > $remaining + 0.001) {
            return back()->withErrors(['amount' => 'Nominal melebihi sisa hutang Rp '.number_format($remaining, 0, ',', '.')]);
        }
        DB::transaction(function () use ($supplierPayable, $data) {
            PayablePayment::create([
                'supplier_payable_id' => $supplierPayable->id,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);
            $paid = (float) $supplierPayable->paid_amount + (float) $data['amount'];
            $supplierPayable->update([
                'paid_amount' => $paid,
                'status' => $paid >= (float) $supplierPayable->total_amount - 0.001 ? 'paid' : 'partial',
            ]);
        });

        return back()->with('success', 'Pembayaran hutang supplier dicatat.');
    }

    // ── Stock opname berbatch ───────────────────────────────────────

    public function stockOpnames(Request $request)
    {
        $this->need('view-inventori');
        $outletId = $this->selectedOutletId($request);
        $opnames = PharmacyStockOpname::with(['outlet', 'creator'])->withCount('items')->where('outlet_id', $outletId)->latest('id')->paginate(20);
        $outlets = auth()->user()->accessibleOutlets()->get(['id', 'name']);

        return view('app.pharmacy.stock-opnames', compact('opnames', 'outletId', 'outlets'));
    }

    public function stockOpnameStore(Request $request)
    {
        $this->need('create-inventori');
        $data = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $outletId = (int) $data['outlet_id'];
        abort_unless(in_array($outletId, $this->outletIds(), true), 403);
        $batches = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)->where('status', ProductBatch::STATUS_ACTIVE)->where('quantity_available', '>', 0)
            ->orderBy('product_id')->orderBy('expiry_date')->get();
        if ($batches->isEmpty()) {
            return back()->withErrors(['outlet_id' => 'Tidak ada batch aktif untuk dihitung di outlet ini.']);
        }
        $opname = DB::transaction(function () use ($data, $outletId, $batches) {
            $prefix = 'SO-'.now()->format('Ymd').'-';
            $last = PharmacyStockOpname::where('opname_number', 'like', $prefix.'%')->orderByDesc('opname_number')->value('opname_number');
            $seq = $last ? ((int) substr($last, -4) + 1) : 1;
            $opname = PharmacyStockOpname::create([
                'opname_number' => $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'outlet_id' => $outletId,
                'created_by' => auth()->id(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($batches as $batch) {
                PharmacyStockOpnameItem::create([
                    'opname_id' => $opname->id,
                    'product_id' => $batch->product_id,
                    'batch_id' => $batch->id,
                    'system_qty' => $batch->quantity_available,
                    'actual_qty' => $batch->quantity_available,
                    'difference' => 0,
                ]);
            }

            return $opname;
        });

        return redirect('/app/pharmacy/stock-opnames/'.$opname->id)->with('success', 'Draft stock opname dibuat. Masukkan jumlah fisik lalu setujui.');
    }

    public function stockOpnameShow(int $id)
    {
        $this->need('view-inventori');
        $opname = PharmacyStockOpname::with(['outlet', 'creator', 'items.product', 'items.batch'])->findOrFail($id);
        abort_unless(in_array((int) $opname->outlet_id, $this->outletIds(), true), 403);

        return view('app.pharmacy.stock-opname-show', compact('opname'));
    }

    public function stockOpnameUpdate(Request $request, int $id)
    {
        $this->need('edit-inventori');
        $opname = PharmacyStockOpname::with('items')->findOrFail($id);
        abort_unless(in_array((int) $opname->outlet_id, $this->outletIds(), true), 403);
        abort_if($opname->status !== 'draft', 422, 'Stock opname sudah selesai.');
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.actual_qty' => ['required', 'numeric', 'min:0', 'max:999999'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($opname, $data) {
            foreach ($opname->items as $item) {
                $row = $data['items'][$item->id] ?? null;
                if (! $row) {
                    continue;
                }
                $actual = Decimal::qty($row['actual_qty']);
                $diff = Decimal::qty(Decimal::sub($actual, $item->system_qty));
                $item->update(['actual_qty' => $actual, 'difference' => $diff, 'notes' => $row['notes'] ?? null]);
            }
        });

        return redirect('/app/pharmacy/stock-opnames/'.$opname->id)->with('success', 'Jumlah fisik disimpan.');
    }

    public function stockOpnameApprove(int $id, BatchInventoryService $inventory)
    {
        $this->need('edit-inventori');
        $opname = PharmacyStockOpname::with('items.batch')->findOrFail($id);
        abort_unless(in_array((int) $opname->outlet_id, $this->outletIds(), true), 403);
        abort_if($opname->status !== 'draft', 422, 'Stock opname sudah selesai.');
        DB::transaction(function () use ($opname, $inventory) {
            foreach ($opname->items as $item) {
                if (Decimal::cmp($item->difference, 0) === 0 || ! $item->batch_id) {
                    continue;
                }
                $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->find($item->batch_id);
                if (! $batch) {
                    continue;
                }
                $inventory->adjustBatch(
                    $batch,
                    $item->difference,
                    'stock_opname',
                    'Penyesuaian stock opname '.$opname->opname_number.($item->notes ? ' · '.$item->notes : ''),
                    auth()->id(),
                    'opname:'.$item->id
                );
            }
            $opname->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        });

        return redirect('/app/pharmacy/stock-opnames/'.$opname->id)->with('success', 'Stock opname disetujui dan stok batch disesuaikan.');
    }
}
