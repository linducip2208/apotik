@extends('app.layout')
@section('title','Keuangan Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Keuangan</li></ol>
        <h1 class="page-title">Keuangan & Intelijen Farmasi</h1>
        <p class="page-subtitle">HPP berbasis batch, laba kotor, laba bersih, valuasi persediaan, dan break-even.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
            <div><label class="form-label small mb-1">Outlet</label><select name="outlet_id" class="form-select form-select-sm">@foreach(auth()->user()->accessibleOutlets()->get(['id','name']) as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div><label class="form-label small mb-1">Mulai</label><input type="date" name="start_date" value="{{ $start }}" class="form-control form-control-sm"></div>
            <div><label class="form-label small mb-1">Sampai</label><input type="date" name="end_date" value="{{ $end }}" class="form-control form-control-sm"></div>
            <div><label class="form-label small mb-1">Target laba</label><input type="number" step="0.01" min="0" name="target_profit" value="{{ $target }}" class="form-control form-control-sm" style="width:130px"></div>
            <button class="btn btn-primary btn-sm">Tampilkan</button>
        </form>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-6 col-xl-3"><div class="card"><div class="card-body"><div class="text-muted small">Omzet bersih</div><div class="fs-4 fw-semibold">Rp {{ number_format((float)($summary['net_revenue'] ?? 0),0,',','.') }}</div><div class="small text-muted">Bruto Rp {{ number_format((float)($summary['gross_revenue'] ?? 0),0,',','.') }} · Retur Rp {{ number_format((float)($summary['returns'] ?? 0),0,',','.') }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card"><div class="card-body"><div class="text-muted small">HPP batch (neto)</div><div class="fs-4 fw-semibold">Rp {{ number_format((float)($summary['cogs'] ?? 0),0,',','.') }}</div><div class="small text-muted">Retur HPP Rp {{ number_format((float)($summary['return_cogs'] ?? 0),0,',','.') }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card"><div class="card-body"><div class="text-muted small">Laba kotor</div><div class="fs-4 fw-semibold">Rp {{ number_format((float)($summary['gross_profit'] ?? 0),0,',','.') }}</div><div class="small text-muted">Margin {{ number_format((float)($summary['gross_margin_percent'] ?? 0),2,',','.') }}%</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card"><div class="card-body"><div class="text-muted small">Laba bersih</div><div class="fs-4 fw-semibold">Rp {{ number_format((float)($summary['net_profit'] ?? 0),0,',','.') }}</div><div class="small text-muted">Biaya operasional Rp {{ number_format((float)($summary['operating_expenses'] ?? 0),0,',','.') }}</div></div></div></div>
</div>

<div class="row g-app mb-4">
    <div class="col-xl-6">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Break-Even Point</h2></div><div class="card-body">
            @php($bep = $summary['break_even'] ?? [])
            <div class="row g-3 small">
                <div class="col-6"><div class="text-muted">Biaya tetap</div><div class="fw-semibold">Rp {{ number_format((float)($bep['fixed_costs'] ?? 0),0,',','.') }}</div></div>
                <div class="col-6"><div class="text-muted">Biaya variabel</div><div class="fw-semibold">Rp {{ number_format((float)($bep['variable_costs'] ?? 0),0,',','.') }}</div></div>
                <div class="col-6"><div class="text-muted">Margin kontribusi</div><div class="fw-semibold">Rp {{ number_format((float)($bep['contribution_margin'] ?? 0),0,',','.') }} ({{ number_format((float)($bep['contribution_margin_ratio'] ?? 0)*100,2,',','.') }}%)</div></div>
                <div class="col-6"><div class="text-muted">BEP omzet</div><div class="fw-semibold">{{ isset($bep['break_even_revenue']) ? 'Rp '.number_format((float)$bep['break_even_revenue'],0,',','.') : '-' }}</div></div>
                <div class="col-6"><div class="text-muted">BEP unit</div><div class="fw-semibold">{{ isset($bep['break_even_units']) ? number_format((float)$bep['break_even_units'],2,',','.') : '-' }}</div></div>
                <div class="col-6"><div class="text-muted">Target omzet (laba Rp {{ number_format((float)($bep['target_profit'] ?? 0),0,',','.') }})</div><div class="fw-semibold">{{ isset($bep['target_revenue']) ? 'Rp '.number_format((float)$bep['target_revenue'],0,',','.') : '-' }}</div></div>
            </div>
        </div></div>
    </div>
    <div class="col-xl-6">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">Persediaan & Rekonsiliasi</h2></div><div class="card-body">
            <div class="row g-3 small">
                <div class="col-6"><div class="text-muted">Valuasi persediaan</div><div class="fw-semibold">Rp {{ number_format((float)($summary['inventory_valuation'] ?? 0),0,',','.') }}</div></div>
                <div class="col-6"><div class="text-muted">Kerugian kedaluwarsa</div><div class="fw-semibold text-danger">Rp {{ number_format((float)($summary['expired_inventory_loss'] ?? 0),0,',','.') }}</div></div>
                <div class="col-6"><div class="text-muted">Pembayaran diterima</div><div class="fw-semibold">Rp {{ number_format((float)($summary['payments_received'] ?? 0),0,',','.') }}</div></div>
                <div class="col-6"><div class="text-muted">Selisih piutang berjalan</div><div class="fw-semibold">Rp {{ number_format((float)($summary['receivable_current'] ?? 0),0,',','.') }}</div></div>
            </div>
        </div></div>
    </div>
</div>

<div class="row g-app">
    <div class="col-xl-6">
        <div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Obat terlaris</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Obat</th><th class="table-num">Qty</th><th class="table-num">Omzet</th><th class="table-num">Laba</th></tr></thead><tbody>
            @forelse($best as $row)<tr><td>{{ $row['name'] }}</td><td class="table-num">{{ $row['qty_sold'] }}</td><td class="table-num">Rp {{ number_format((float)$row['revenue'],0,',','.') }}</td><td class="table-num">Rp {{ number_format((float)$row['profit'],0,',','.') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-3">Belum ada penjualan.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Slow-moving (30 hari)</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Obat</th><th class="table-num">Stok</th><th class="table-num">Nilai</th></tr></thead><tbody>
            @forelse($slow as $row)<tr><td>{{ $row['name'] }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['stock'],3,',','.'),'0'),',') }}</td><td class="table-num">Rp {{ number_format((float)$row['value'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-3">Semua stok bergerak.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Dead stock (90 hari)</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Obat</th><th class="table-num">Stok</th><th class="table-num">Nilai</th></tr></thead><tbody>
            @forelse($dead as $row)<tr><td>{{ $row['name'] }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['stock'],3,',','.'),'0'),',') }}</td><td class="table-num">Rp {{ number_format((float)$row['value'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-3">Tidak ada dead stock.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
</div>
@endsection
