<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PatientDeposit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientDepositController extends Controller
{
    private function need(string $perm): void
    {
        abort_unless(auth()->user()?->hasPermission($perm) || auth()->user()?->hasPermission('*'), 403, 'Anda tidak memiliki akses deposit pasien.');
    }

    private function outletIds(): array
    {
        return auth()->user()?->getAccessibleOutletIds() ?? [];
    }

    public function index(Request $request)
    {
        $this->need('view-transaksi');
        $ids = $this->outletIds();
        $oid = $request->filled('outlet_id') ? (int) $request->outlet_id : (int) ($ids[0] ?? 0);
        abort_unless(in_array($oid, $ids, true), 403);
        $deposits = PatientDeposit::with(['customer', 'outlet', 'user'])
            ->where('outlet_id', $oid)->latest('id')->paginate(25)->withQueryString();
        $customers = Customer::where('active', true)->orderBy('name')->limit(500)->get(['id', 'name', 'phone', 'deposit_balance']);
        $outlets = auth()->user()->accessibleOutlets()->get(['id', 'name']);
        $totalBalance = (float) Customer::where('deposit_balance', '>', 0)->sum('deposit_balance');

        return view('app.pharmacy.patient-deposits', compact('deposits', 'customers', 'outlets', 'oid', 'totalBalance'));
    }

    public function store(Request $request)
    {
        $this->need('create-transaksi');
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'type' => ['required', 'in:topup,use'],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $oid = (int) $data['outlet_id'];
        abort_unless(in_array($oid, $this->outletIds(), true), 403, 'Akses ditolak untuk outlet ini.');
        $deposit = DB::transaction(function () use ($data, $oid) {
            $customer = Customer::whereKey($data['customer_id'])->lockForUpdate()->firstOrFail();
            $amount = (float) $data['amount'];
            $current = (float) $customer->deposit_balance;
            if ($data['type'] === 'use') {
                if ($amount > $current + 0.001) {
                    throw ValidationException::withMessages(['amount' => 'Saldo deposit tidak cukup (saldo Rp '.number_format($current, 0, ',', '.').').']);
                }
                $newBalance = $current - $amount;
                $signed = -$amount;
            } else {
                $newBalance = $current + $amount;
                $signed = $amount;
            }
            $customer->update(['deposit_balance' => $newBalance]);
            $prefix = 'DEP-'.now()->format('Ymd').'-';
            $last = PatientDeposit::where('deposit_number', 'like', $prefix.'%')->orderByDesc('deposit_number')->value('deposit_number');
            $seq = $last ? ((int) substr($last, -4) + 1) : 1;

            return PatientDeposit::create([
                'deposit_number' => $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'customer_id' => $customer->id,
                'outlet_id' => $oid,
                'user_id' => auth()->id(),
                'type' => $data['type'],
                'amount' => $signed,
                'balance_after' => $newBalance,
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect('/app/pharmacy/patient-deposits?outlet_id='.$oid)->with('success', 'Deposit pasien dicatat: '.$deposit->deposit_number);
    }
}
