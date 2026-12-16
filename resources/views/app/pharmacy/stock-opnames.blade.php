@extends('app.layout')
@section('title', 'Stock Opname Batch')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy/inventory">Inventaris</a></li><li class="breadcrumb-item active">Stock Opname</li></ol></nav>
        <h1 class="page-title">Stock Opname Batch</h1>
        <p class="page-subtitle">Hitung fisik stok per batch/lot, setujui, dan stok tersesuaikan otomatis dengan jejak ledger.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex gap-2"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId == $o->id)>{{ $o->name }}</option>@endforeach</select></form>
    </div>
</div>
@if(session('success'))<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>@endif
<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Daftar stock opname</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>No Opname</th><th>Dibuat</th><th class="table-num">Item</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($opnames as $op)
                <tr>
                    <td class="font-monospace">{{ $op->opname_number }}</td>
                    <td class="small">{{ $op->created_at?->format('d M Y H:i') }}</td>
                    <td class="table-num">{{ $op->items_count }}</td>
                    <td><span class="badge bg-{{ $op->status === 'approved' ? 'success' : 'warning text-dark' }}">{{ $op->status }}</span></td>
                    <td class="text-end"><a class="btn btn-light btn-sm" href="{{ route('pharmacy.stock-opnames.show', $op->id) }}">Buka</a></td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada stock opname.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if($opnames->hasPages())<div class="table-footer">{{ $opnames->links() }}</div>@endif
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Buat draft stock opname</h2></div><div class="card-body">
            @if(auth()->user()->hasPermission('create-inventori'))
            <form method="POST" action="{{ route('pharmacy.stock-opnames.store') }}">
                @csrf
                <input type="hidden" name="outlet_id" value="{{ $outletId }}">
                <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" rows="2" class="form-control" maxlength="1000" placeholder="Contoh: opname akhir bulan"></textarea></div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Buat Draft dari Batch Aktif</button>
                <div class="form-text">Semua batch aktif dengan stok tersedia di outlet akan dimasukkan ke draft untuk dihitung fisiknya.</div>
            </form>
            @else<p class="small text-muted mb-0">Anda hanya memiliki akses lihat.</p>@endif
        </div></div>
    </div>
</div>
@endsection
