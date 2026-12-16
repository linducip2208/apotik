@extends('app.layout')
@section('title','Katalog Obat')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Katalog Obat</li></ol>
        <h1 class="page-title">Katalog Obat</h1>
        <p class="page-subtitle">Master data obat, klasifikasi resep, komposisi, dan satuan.</p>
    </div>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="card mb-4">
    <div class="card-header"><h2 class="card-title h6 mb-0">Tambah obat</h2></div>
    <div class="card-body">
        <form method="POST" action="/app/pharmacy/medicines" class="row g-3">@csrf
            <div class="col-md-4"><label class="form-label">Nama obat *</label><input name="name" class="form-control" required maxlength="255"></div>
            <div class="col-md-4"><label class="form-label">Nama generik</label><input name="generic_name" class="form-control" maxlength="255"></div>
            <div class="col-md-4"><label class="form-label">Kandungan aktif</label><input name="active_ingredients" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Kekuatan</label><input name="strength" class="form-control" placeholder="500 mg"></div>
            <div class="col-md-2"><label class="form-label">Bentuk sediaan</label><input name="dosage_form" class="form-control" placeholder="Tablet"></div>
            <div class="col-md-3"><label class="form-label">Klasifikasi *</label><select name="prescription_class" class="form-select">@foreach(\App\Models\Product::PRESCRIPTION_CLASSES as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Outlet</label><select name="outlet_id" class="form-select"><option value="">Semua / pusat</option>@foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Satuan dasar</label><select name="unit_id" class="form-select"><option value="">-</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Harga pokok</label><input type="number" step="0.01" min="0" name="cost_price" class="form-control" value="0"></div>
            <div class="col-md-2"><label class="form-label">Harga jual</label><input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="0"></div>
            <div class="col-md-2"><label class="form-label">Pabrikan</label><input name="manufacturer" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">No. izin edar</label><input name="registration_number" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Min stok</label><input type="number" min="0" name="min_stock" class="form-control" value="0"></div>
            <div class="col-md-2"><label class="form-label">Maks stok</label><input type="number" min="0" name="max_stock" class="form-control" value="0"></div>
            <div class="col-12"><label class="form-label">Instruksi penyimpanan</label><input name="storage_instructions" class="form-control"></div>
            <div class="col-md-4 d-flex align-items-end gap-3">
                <input type="hidden" name="batch_tracked" value="0"><label class="form-check"><input type="checkbox" name="batch_tracked" value="1" class="form-check-input" checked> Batch/lot tracked (FEFO)</label>
                <input type="hidden" name="requires_prescription" value="0"><label class="form-check"><input type="checkbox" name="requires_prescription" value="1" class="form-check-input"> Wajib resep</label>
            </div>
            <div class="col-md-8 d-flex align-items-end"><button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Simpan obat</button></div>
        </form>
    </div>
</div>

<div class="card table-card">
    <div class="card-header">
        <form method="GET" class="row g-2 w-100">
            <div class="col-md-5"><input name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari nama / generik / kandungan..."></div>
            <div class="col-md-4"><select name="prescription_class" class="form-select form-select-sm"><option value="">Semua klasifikasi</option>@foreach(\App\Models\Product::PRESCRIPTION_CLASSES as $k=>$v)<option value="{{ $k }}" @selected(request('prescription_class')===$k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-3"><button class="btn btn-light btn-sm">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nama / Generik</th><th>Klasifikasi</th><th>Kekuatan</th><th>Satuan</th><th>Stok</th><th class="table-num">Harga jual</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($medicines as $m)
                <tr>
                    <td><strong>{{ $m->name }}</strong><span class="cell-sub d-block text-muted small">{{ $m->generic_name ?: '-' }} · {{ $m->active_ingredients ?: '' }}</span></td>
                    <td><span class="badge bg-{{ $m->requiresPrescription() ? 'danger' : 'secondary' }}">{{ \App\Models\Product::PRESCRIPTION_CLASSES[$m->prescription_class] ?? $m->prescription_class }}</span></td>
                    <td>{{ $m->strength ?: '-' }}</td>
                    <td>{{ $m->unit?->name ?? '-' }}</td>
                    <td>{{ number_format((int)$m->current_stock) }}</td>
                    <td class="table-num">Rp {{ number_format((float)$m->selling_price, 0, ',', '.') }}</td>
                    <td>
                        <details>
                            <summary class="btn btn-light btn-sm">Edit</summary>
                            <form method="POST" action="/app/pharmacy/medicines/{{ $m->id }}" class="row g-2 mt-2" style="min-width:420px">@csrf @method('PUT')
                                <div class="col-6"><input name="name" value="{{ $m->name }}" class="form-control form-control-sm" required></div>
                                <div class="col-6"><input name="generic_name" value="{{ $m->generic_name }}" class="form-control form-control-sm" placeholder="Nama generik"></div>
                                <div class="col-6"><input name="active_ingredients" value="{{ $m->active_ingredients }}" class="form-control form-control-sm" placeholder="Kandungan aktif"></div>
                                <div class="col-3"><input name="strength" value="{{ $m->strength }}" class="form-control form-control-sm" placeholder="Kekuatan"></div>
                                <div class="col-3"><input name="dosage_form" value="{{ $m->dosage_form }}" class="form-control form-control-sm" placeholder="Sediaan"></div>
                                <div class="col-6"><select name="prescription_class" class="form-select form-select-sm">@foreach(\App\Models\Product::PRESCRIPTION_CLASSES as $k=>$v)<option value="{{ $k }}" @selected($m->prescription_class===$k)>{{ $v }}</option>@endforeach</select></div>
                                <div class="col-3"><input type="number" step="0.01" name="selling_price" value="{{ $m->selling_price }}" class="form-control form-control-sm"></div>
                                <div class="col-3"><input type="number" step="0.01" name="cost_price" value="{{ $m->cost_price }}" class="form-control form-control-sm"></div>
                                <div class="col-4"><input type="number" name="min_stock" value="{{ $m->min_stock }}" class="form-control form-control-sm" placeholder="Min stok"></div>
                                <div class="col-4"><input type="number" name="max_stock" value="{{ $m->max_stock }}" class="form-control form-control-sm" placeholder="Maks stok"></div>
                                <div class="col-4"><select name="unit_id" class="form-select form-select-sm"><option value="">Satuan dasar</option>@foreach($units as $u)<option value="{{ $u->id }}" @selected($m->unit_id===$u->id)>{{ $u->name }}</option>@endforeach</select></div>
                                <div class="col-12 d-flex gap-3">
                                    <input type="hidden" name="batch_tracked" value="0"><label class="form-check form-check-sm"><input type="checkbox" name="batch_tracked" value="1" class="form-check-input" @checked($m->batch_tracked)> Batch FEFO</label>
                                    <input type="hidden" name="requires_prescription" value="0"><label class="form-check form-check-sm"><input type="checkbox" name="requires_prescription" value="1" class="form-check-input" @checked($m->requires_prescription)> Wajib resep</label>
                                </div>
                                <div class="col-12"><button class="btn btn-primary btn-sm">Simpan perubahan</button></div>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada obat farmasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $medicines->links() }}</div>
</div>
@endsection
