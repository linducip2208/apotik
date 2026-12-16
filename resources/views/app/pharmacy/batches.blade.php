@extends('app.layout')
@section('title','Batch & Lot')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Batch & Lot</li></ol>
        <h1 class="page-title">Batch & Lot</h1>
        <p class="page-subtitle">Penerimaan batch, FEFO, karantina, dan penyesuaian stok.</p>
    </div>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="card mb-4">
    <div class="card-header"><h2 class="card-title h6 mb-0">Terima batch baru</h2></div>
    <div class="card-body">
        <form method="POST" action="/app/pharmacy/batches" class="row g-3">@csrf
            <div class="col-md-3"><label class="form-label">Outlet *</label><select name="outlet_id" class="form-select" required>@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Obat *</label><select name="product_id" class="form-select" required><option value="">Pilih obat...</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">No. batch *</label><input name="batch_number" class="form-control" required maxlength="120"></div>
            <div class="col-md-3"><label class="form-label">Kedaluwarsa *</label><input type="date" name="expiry_date" class="form-control" required min="{{ today()->toDateString() }}"></div>
            <div class="col-md-2"><label class="form-label">Jumlah *</label><input type="number" name="quantity" min="1" step="1" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label">Harga pokok *</label><input type="number" name="unit_cost" min="0" step="0.01" class="form-control" required value="0"></div>
            <div class="col-md-4"><label class="form-label">Catatan</label><input name="notes" class="form-control" maxlength="1000"></div>
            <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary"><i class="bi bi-box-arrow-in-down"></i> Simpan batch</button></div>
        </form>
    </div>
</div>

<div class="card table-card">
    <div class="card-header">
        <form method="GET" class="row g-2 w-100">
            <div class="col-md-3"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="status" class="form-select form-select-sm"><option value="">Semua status</option>@foreach(['active','quarantined','recalled','expired','damaged','depleted'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
            <div class="col-md-4"><input name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari batch / obat..."></div>
            <div class="col-md-2"><button class="btn btn-light btn-sm w-100">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Obat</th><th>Batch</th><th>Kedaluwarsa</th><th class="table-num">Tersedia</th><th class="table-num">Karantina</th><th class="table-num">HPP</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($batches as $b)
                <tr>
                    <td>{{ $b->product?->name ?? '-' }}<span class="cell-sub d-block text-muted small">{{ $b->outlet?->name }}</span></td>
                    <td>{{ $b->batch_number }}</td>
                    <td>{{ $b->expiry_date?->toDateString() }} @if($b->isExpired())<span class="badge bg-danger">Expired</span>@endif</td>
                    <td class="table-num">{{ rtrim(rtrim(number_format((float)$b->quantity_available,3,',','.'),'0'),',') }}</td>
                    <td class="table-num">{{ rtrim(rtrim(number_format((float)$b->quantity_quarantined,3,',','.'),'0'),',') }}</td>
                    <td class="table-num">Rp {{ number_format((float)$b->unit_cost,0,',','.') }}</td>
                    <td><span class="badge bg-{{ $b->status==='active' ? 'success' : 'warning' }}">{{ $b->status }}</span></td>
                    <td>
                        <details>
                            <summary class="btn btn-light btn-sm">Kelola</summary>
                            <form method="POST" action="/app/pharmacy/batches/{{ $b->id }}/adjust" class="row g-2 mt-2" style="min-width:340px">@csrf
                                <div class="col-6"><select name="action" class="form-select form-select-sm"><option value="adjust">Sesuaikan stok</option><option value="status">Ubah status</option></select></div>
                                <div class="col-6"><input type="number" name="quantity" class="form-control form-control-sm" placeholder="+/- jumlah"></div>
                                <div class="col-6"><select name="status" class="form-select form-select-sm"><option value="">Status...</option>@foreach(['active','quarantined','recalled','expired','damaged'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div>
                                <div class="col-6"><input name="reason" class="form-control form-control-sm" placeholder="Alasan"></div>
                                <div class="col-12"><button class="btn btn-primary btn-sm">Terapkan</button></div>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada batch.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $batches->links() }}</div>
</div>
@endsection
