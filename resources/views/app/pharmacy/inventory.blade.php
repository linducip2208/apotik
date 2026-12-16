@extends('app.layout')
@section('title','Inventaris Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Inventaris</li></ol>
        <h1 class="page-title">Inventaris Farmasi</h1>
        <p class="page-subtitle">Posisi stok batch tersedia, karantina, dan nilai persediaan per outlet.</p>
    </div>
    <div class="page-actions">
        <form method="GET"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach(auth()->user()->accessibleOutlets()->get(['id','name']) as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></form>
        <a class="btn btn-light" href="/app/pharmacy/batches?outlet_id={{ $outletId }}"><i class="bi bi-boxes"></i> Batch</a>
        <a class="btn btn-light" href="/app/pharmacy/expiration?outlet_id={{ $outletId }}"><i class="bi bi-calendar-x"></i> Kedaluwarsa</a>
        <a class="btn btn-light" href="/app/pharmacy/export/inventory/pdf?outlet_id={{ $outletId }}"><i class="bi bi-file-pdf"></i> PDF</a>
        <a class="btn btn-light" href="/app/pharmacy/export/inventory/xlsx?outlet_id={{ $outletId }}"><i class="bi bi-file-earmark-excel"></i> Excel</a>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Valuasi persediaan</div><div class="fs-4 fw-semibold">Rp {{ number_format((float)($summary['inventory_valuation'] ?? 0),0,',','.') }}</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Kerugian batch expired</div><div class="fs-4 fw-semibold text-danger">Rp {{ number_format((float)($summary['expired_inventory_loss'] ?? 0),0,',','.') }}</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Produk dipantau</div><div class="fs-4 fw-semibold">{{ count($rows) }}</div></div></div></div>
</div>

<div class="card table-card">
    <div class="card-header"><h2 class="card-title h6 mb-0">Stok per produk</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Produk</th><th class="table-num">Batch</th><th class="table-num">Tersedia</th><th class="table-num">Karantina</th><th class="table-num">Expired Qty</th><th class="table-num">Nilai Persediaan</th><th class="table-num">Min / Maks</th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td><strong>{{ $r['product']->name }}</strong><span class="d-block small text-muted">{{ $r['product']->sku }} · {{ $r['product']->unit?->name }}</span></td>
                    <td class="table-num">{{ $r['batches'] }}</td>
                    <td class="table-num">{{ rtrim(rtrim(number_format((float)$r['available'],3,',','.'),'0'),',') }}</td>
                    <td class="table-num">{{ rtrim(rtrim(number_format((float)$r['quarantined'],3,',','.'),'0'),',') }}</td>
                    <td class="table-num text-danger">{{ rtrim(rtrim(number_format((float)$r['expired_qty'],3,',','.'),'0'),',') }}</td>
                    <td class="table-num">Rp {{ number_format((float)$r['valuation'],0,',','.') }}</td>
                    <td class="table-num">{{ number_format((int)$r['product']->min_stock) }} / {{ number_format((int)$r['product']->max_stock) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada stok farmasi di outlet ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
