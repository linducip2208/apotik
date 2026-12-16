@extends('app.layout')
@section('title', 'Deposit Pasien')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy/finance">Keuangan</a></li><li class="breadcrumb-item active">Deposit Pasien</li></ol></nav>
        <h1 class="page-title">Deposit Pasien</h1>
        <p class="page-subtitle">Top-up dan pemakaian saldo deposit pasien apotek.</p>
    </div>
    <div class="page-actions">
        <span class="badge bg-info fs-6">Total saldo pasien: Rp {{ number_format($totalBalance, 0, ',', '.') }}</span>
        <form method="GET" class="d-flex gap-2"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($oid == $o->id)>{{ $o->name }}</option>@endforeach</select></form>
    </div>
</div>
@if(session('success'))<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>@endif
<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Riwayat deposit</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>No</th><th>Pasien</th><th>Tipe</th><th class="table-num">Nominal</th><th class="table-num">Saldo</th><th>Waktu</th></tr></thead>
                <tbody>
                @forelse($deposits as $d)
                <tr>
                    <td class="font-monospace small">{{ $d->deposit_number }}</td>
                    <td><div class="fw-semibold">{{ $d->customer->name ?? '-' }}</div><small class="text-muted">{{ $d->customer->phone }}</small></td>
                    <td><span class="badge bg-{{ $d->type === 'topup' ? 'success' : 'warning text-dark' }}">{{ $d->type }}</span></td>
                    <td class="table-num {{ $d->amount < 0 ? 'text-danger' : 'text-success' }}">{{ $d->amount > 0 ? '+' : '' }}Rp {{ number_format((float)$d->amount, 0, ',', '.') }}</td>
                    <td class="table-num">Rp {{ number_format((float)$d->balance_after, 0, ',', '.') }}</td>
                    <td class="small text-muted">{{ $d->created_at?->format('d M Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi deposit.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if($deposits->hasPages())<div class="table-footer">{{ $deposits->links() }}</div>@endif
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Catat deposit</h2></div><div class="card-body">
            @if(auth()->user()->hasPermission('create-transaksi'))
            <form method="POST" action="{{ route('pharmacy.patient-deposits.store') }}">
                @csrf
                <input type="hidden" name="outlet_id" value="{{ $oid }}">
                <div class="mb-3"><label class="form-label">Pasien *</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">— Pilih pasien —</option>
                        @foreach($customers as $c)<option value="{{ $c->id }}" @selected((string)old('customer_id') === (string)$c->id)>{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }} (saldo Rp {{ number_format((float)$c->deposit_balance, 0, ',', '.') }})</option>@endforeach
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><label class="form-label">Tipe *</label><select name="type" class="form-select" required><option value="topup" @selected(old('type') === 'topup')>Top-up</option><option value="use" @selected(old('type') === 'use')>Pemakaian</option></select></div>
                    <div class="col-6"><label class="form-label">Nominal (Rp) *</label><input type="number" name="amount" min="1" step="1" class="form-control" value="{{ old('amount') }}" required></div>
                </div>
                <div class="mb-3"><label class="form-label">Referensi</label><input name="reference_number" class="form-control" value="{{ old('reference_number') }}" maxlength="100"></div>
                <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea></div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Simpan Deposit</button>
            </form>
            @else<p class="small text-muted mb-0">Anda hanya memiliki akses lihat.</p>@endif
        </div></div>
    </div>
</div>
@endsection
