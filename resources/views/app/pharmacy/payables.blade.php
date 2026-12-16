@extends('app.layout')
@section('title', 'Hutang Supplier')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy/finance">Keuangan</a></li><li class="breadcrumb-item active">Hutang Supplier</li></ol></nav>
        <h1 class="page-title">Hutang Supplier</h1>
        <p class="page-subtitle">Catat pembayaran hutang pembelian obat dan bahan apotek.</p>
    </div>
    <div class="page-actions"><span class="badge bg-warning text-dark fs-6">Sisa hutang: Rp {{ number_format($totalRemaining, 0, ',', '.') }}</span></div>
</div>
@if(session('success'))<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>@endif
<div class="card table-card">
    <div class="table-toolbar"><form method="GET" class="d-flex gap-2"><select name="status" class="form-select" style="max-width:180px" onchange="this.form.submit()"><option value="">Semua status</option>@foreach(['unpaid'=>'Belum bayar','partial'=>'Sebagian','paid'=>'Lunas'] as $v=>$l)<option value="{{ $v }}" {{ request('status') === $v ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></form></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Supplier / PO</th><th>Invoice</th><th>Jatuh tempo</th><th class="table-num">Total</th><th class="table-num">Dibayar</th><th class="table-num">Sisa</th><th>Status</th><th>Bayar</th></tr></thead>
        <tbody>
        @forelse($payables as $p)
        @php($remain = (float)$p->total_amount - (float)$p->paid_amount)
        <tr>
            <td><div class="fw-semibold">{{ $p->supplier->name ?? '-' }}</div><small class="text-muted">{{ $p->purchaseOrder->po_number ?? '-' }}</small></td>
            <td class="small">{{ $p->invoice_number ?: '-' }}</td>
            <td class="small">{{ $p->due_date?->format('d M Y') ?? '-' }}</td>
            <td class="table-num">Rp {{ number_format((float)$p->total_amount, 0, ',', '.') }}</td>
            <td class="table-num">Rp {{ number_format((float)$p->paid_amount, 0, ',', '.') }}</td>
            <td class="table-num fw-semibold">Rp {{ number_format($remain, 0, ',', '.') }}</td>
            <td><span class="badge bg-{{ $p->status === 'paid' ? 'success' : ($p->status === 'partial' ? 'warning text-dark' : 'danger') }}">{{ $p->status }}</span></td>
            <td style="min-width:240px">
                @if($remain > 0 && auth()->user()->hasPermission('create-pembelian'))
                <form method="POST" action="{{ route('pharmacy.payables.pay', $p) }}" class="d-flex flex-wrap gap-1">
                    @csrf
                    <input type="number" name="amount" min="1" step="1" max="{{ $remain }}" value="{{ (int)$remain }}" class="form-control form-control-sm" style="width:110px" required>
                    <input name="reference_number" class="form-control form-control-sm" style="width:110px" placeholder="Ref">
                    <button class="btn btn-sm btn-primary" type="submit">Bayar</button>
                </form>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada hutang supplier.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($payables->hasPages())<div class="table-footer">{{ $payables->links() }}</div>@endif
</div>
@endsection
