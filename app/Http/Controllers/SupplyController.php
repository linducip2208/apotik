<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\WriteOff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CRUD halaman pembelian & inventori apotek: permintaan pembelian,
 * purchase order, transfer stok, write-off, konversi satuan.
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

    // GöÇGöÇ Permintaan pembelian GöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇGöÇ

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
        $this->authorizeOutlet($data['outlet_id'] ?? null);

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
    // Purchase order: ubah draft + alur status

    public function poEdit(PurchaseOrder $order)
    {
        $this->need('edit-pembelian');
        abort_if($order->status !== 'draft', 422, 'Hanya PO draft yang bisa diubah.');

        return view('app.pages.supply-po-form', [
            'order' => $order,
            'suppliers' => Supplier::where('active', true)->orderBy('name')->get(['id', 'name']),
            'outlets' => $this->outlets(),
        ]);
    }

    public function poUpdate(Request $request, PurchaseOrder $order)
    {
        $this->need('edit-pembelian');
        abort_if($order->status !== 'draft', 422, 'Hanya PO draft yang bisa diubah.');

        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'outlet_id' => 'required|exists:outlets,id',
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);
        $order->update($data);

        return redirect('/app/purchase-orders')->with('success', 'PO disimpan.');
    }

    public function poDestroy(PurchaseOrder $order)
    {
        $this->need('delete-pembelian');
        abort_if($order->status !== 'draft', 422, 'Hanya PO draft yang bisa dihapus.');

        DB::transaction(function () use ($order) {
            $order->purchaseOrderItems()->delete();
            $order->delete();
        });

        return redirect('/app/purchase-orders')->with('success', 'PO draft dihapus.');
    }

    private function poStatus(PurchaseOrder $order, string $from, string $to, string $perm): \Illuminate\Http\RedirectResponse
    {
        $this->need($perm);
        abort_if($order->status !== $from, 422, "Status PO harus {$from} untuk aksi ini.");

        $order->update(['status' => $to]);

        return redirect('/app/purchase-orders')->with('success', "PO {$order->po_number}: {$from} -> {$to}.");
    }

    public function poOrder(PurchaseOrder $order)
    {
        return $this->poStatus($order, 'draft', 'ordered', 'edit-pembelian');
    }

    public function poReceive(PurchaseOrder $order)
    {
        // Model event otomatis memposting jurnal persediaan/hutang.
        return $this->poStatus($order, 'ordered', 'received', 'edit-pembelian');
    }

    public function poCancel(PurchaseOrder $order)
    {
        $this->need('edit-pembelian');
        abort_if(! in_array($order->status, ['draft', 'ordered'], true), 422, 'PO yang sudah diterima/dibatalkan tidak bisa dibatalkan.');

        $order->update(['status' => 'cancelled']);

        return redirect('/app/purchase-orders')->with('success', "PO {$order->po_number} dibatalkan.");
    }

    // â”€â”€ Transfer stok antar outlet â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    public function transferCreate()
    {
        $this->need('create-inventori');

        $batches = \App\Models\ProductBatch::withoutGlobalScope(\App\Scopes\OutletScope::class)
            ->whereIn('outlet_id', $this->outlets()->pluck('id')->all())
            ->where('status', \App\Models\ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today())
            ->where('quantity_available', '>', 0)
            ->orderBy('expiry_date')
            ->get(['id', 'outlet_id', 'product_id', 'batch_number', 'expiry_date', 'quantity_available'])
            ->groupBy('product_id');

        return view('app.pages.supply-transfer-form', [
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'current_stock']),
            'batchesByProduct' => $batches,
        ]);
    }

    public function transferStore(Request $request)
    {
        $this->need('create-inventori');

        $data = $request->validate([
            'from_outlet_id' => 'required|exists:outlets,id|different:to_outlet_id',
            'to_outlet_id' => 'required|exists:outlets,id',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id' => 'nullable|exists:product_batches,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
        ]);
        $this->authorizeOutlet($data['from_outlet_id'] ?? null);
        $this->authorizeOutlet($data['to_outlet_id'] ?? null);
        foreach ($data['items'] as $idx => $row) {
            if (! empty($row['batch_id'])) {
                $batch = \App\Models\ProductBatch::withoutGlobalScope(\App\Scopes\OutletScope::class)
                    ->where('id', (int) $row['batch_id'])->first();
                if (! $batch || (int) $batch->outlet_id !== (int) $data['from_outlet_id']
                    || (int) $batch->product_id !== (int) $row['product_id']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "items.$idx.batch_id" => 'Batch transfer tidak valid untuk produk/outlet asal.',
                    ]);
                }
            }
        }

        $transfer = DB::transaction(function () use ($data) {
            $prefix = 'STF-' . now()->format('Ymd') . '-';
            $last = StockTransfer::where('transfer_number', 'like', $prefix . '%')->orderByDesc('transfer_number')->first();
            $num = $last ? ((int) substr($last->transfer_number, -4) + 1) : 1;

            $transfer = StockTransfer::create([
                'transfer_number' => $prefix . str_pad((string) $num, 4, '0', STR_PAD_LEFT),
                'from_outlet_id' => $data['from_outlet_id'],
                'to_outlet_id' => $data['to_outlet_id'],
                'user_id' => auth()->id(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $i) {
                $transfer->stockTransferItems()->create([
                    'product_id' => $i['product_id'],
                    'batch_id' => $i['batch_id'] ?? null,
                    'quantity' => $i['quantity'],
                ]);
            }

            return $transfer;
        });

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} dibuat (draft).");
    }

    public function transferSend(StockTransfer $transfer)
    {
        $this->need('edit-inventori');
        abort_if($transfer->status !== 'draft', 422, 'Hanya transfer draft yang bisa dikirim.');

        $transfer->update(['status' => 'sent']);

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} dikirim.");
    }

    public function transferReceive(StockTransfer $transfer)
    {
        // Paritas API: catat mutasi keluar/masuk per outlet + status received.
        $this->need('edit-inventori');
        abort_if($transfer->status === 'received', 422, 'Transfer sudah diterima sebelumnya.');
        abort_if($transfer->status !== 'sent', 422, 'Hanya transfer yang sudah dikirim yang bisa diterima.');

        DB::transaction(function () use ($transfer) {
            $batchTransfer = app(\App\Services\Pharmacy\PharmacyBatchTransferService::class);
            foreach ($transfer->stockTransferItems as $item) {
                $batchTransfer->moveItem($transfer, $item, auth()->id());
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'outlet_id' => $transfer->from_outlet_id,
                    'type' => 'out',
                    'quantity' => $item->quantity,
                    'reference_type' => 'transfer',
                    'reference_id' => $transfer->id,
                    'notes' => 'Transfer keluar #' . $transfer->transfer_number,
                ]);
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'outlet_id' => $transfer->to_outlet_id,
                    'type' => 'in',
                    'quantity' => $item->quantity,
                    'reference_type' => 'transfer',
                    'reference_id' => $transfer->id,
                    'notes' => 'Transfer masuk #' . $transfer->transfer_number,
                ]);
            }
            $transfer->update(['status' => 'received']);
        });

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} diterima.");
    }

    public function transferCancel(StockTransfer $transfer)
    {
        $this->need('edit-inventori');
        abort_if(in_array($transfer->status, ['received', 'cancelled'], true), 422, 'Transfer yang sudah diterima/dibatalkan tidak bisa dibatalkan.');

        $transfer->update(['status' => 'cancelled']);

        return redirect('/app/stock-transfers')->with('success', "Transfer {$transfer->transfer_number} dibatalkan.");
    }

    public function transferDestroy(StockTransfer $transfer)
    {
        $this->need('delete-inventori');
        abort_if($transfer->status !== 'draft', 422, 'Hanya transfer draft yang bisa dihapus.');

        DB::transaction(function () use ($transfer) {
            $transfer->stockTransferItems()->delete();
            $transfer->delete();
        });

        return redirect('/app/stock-transfers')->with('success', 'Transfer draft dihapus.');
    }

    public const WRITEOFF_REASONS = ['expired', 'damaged', 'loss', 'other'];

    // â”€â”€ Write-off: barang rusak/hilang/kadaluarsa â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    // Write-off: kurangi stok + mutasi + jurnal beban otomatis.

    public function writeoffCreate()
    {
        $this->need('create-inventori');

        return view('app.pages.supply-writeoff-form', [
            'outlets' => $this->outlets(),
            'products' => Product::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'current_stock', 'cost_price']),
        ]);
    }

    public function writeoffStore(Request $request)
    {
        $this->need('create-inventori');

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'outlet_id' => 'required|exists:outlets,id',
            'quantity' => 'required|integer|min:1|max:100000',
            'unit_cost' => 'required|numeric|min:0',
            'reason' => 'required|in:' . implode(',', self::WRITEOFF_REASONS),
            'notes' => 'nullable|string|max:1000',
        ]);
        $this->authorizeOutlet($data['outlet_id'] ?? null);

        DB::transaction(function () use ($data) {
            $prefix = 'WO-' . now()->format('Ymd') . '-';
            $last = WriteOff::where('writeoff_number', 'like', $prefix . '%')->orderByDesc('writeoff_number')->value('writeoff_number');
            $seq = $last ? ((int) substr($last, -4) + 1) : 1;

            $record = WriteOff::create($data + [
                'writeoff_number' => $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'user_id' => auth()->id(),
                'total_loss' => (float) $data['unit_cost'] * (int) $data['quantity'],
            ]);

            if ($record->product_variant_id) {
                ProductVariant::whereKey($record->product_variant_id)->decrement('current_stock', $record->quantity);
            } else {
                Product::whereKey($record->product_id)->decrement('current_stock', $record->quantity);
            }

            StockMovement::create([
                'product_id' => $record->product_id,
                'product_variant_id' => $record->product_variant_id,
                'outlet_id' => $record->outlet_id,
                'type' => 'adjustment',
                'quantity' => -$record->quantity,
                'reference_type' => 'writeoff',
                'reference_id' => $record->id,
                'notes' => 'Write-off: ' . $record->writeoff_number,
            ]);

            $expenseAccount = Account::firstOrCreate(
                ['code' => '5-9000'],
                ['name' => 'Beban Write-Off', 'type' => 'expense', 'normal_balance' => 'debit', 'active' => true]
            );
            $inventoryAccount = Account::firstOrCreate(
                ['code' => '1-1300'],
                ['name' => 'Persediaan', 'type' => 'asset', 'normal_balance' => 'debit', 'active' => true]
            );

            $journal = JournalEntry::create([
                'journal_number' => JournalEntry::generateNextNumber(true),
                'journal_date' => today(),
                'reference_type' => 'writeoff',
                'reference_id' => $record->id,
                'description' => 'Write-Off: ' . $record->writeoff_number,
                'status' => 'posted',
                'posted_at' => now(),
            ]);
            $journal->items()->create([
                'account_id' => $expenseAccount->id, 'debit' => $record->total_loss,
                'credit' => 0, 'description' => 'Beban write-off barang',
            ]);
            $journal->items()->create([
                'account_id' => $inventoryAccount->id, 'debit' => 0,
                'credit' => $record->total_loss, 'description' => 'Pengurangan persediaan',
            ]);
        });

        return redirect('/app/stock-adjustments')->with('success', 'Write-off dicatat (stok, mutasi, dan jurnal terposting).');
    }

    // â”€â”€ Konversi satuan â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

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
