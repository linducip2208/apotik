@extends('app.layout')
@section('title','Laporan Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Laporan</li></ol>
        <h1 class="page-title">Laporan & Ekspor Farmasi</h1>
        <p class="page-subtitle">Penjualan obat, persediaan, kedaluwarsa, obat terkontrol, dan perbandingan cabang.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
            <input type="hidden" name="outlet_id" value="{{ $outletId }}">
            <div><label class="form-label small mb-1">Mulai</label><input type="date" name="start_date" value="{{ $start }}" class="form-control form-control-sm"></div>
            <div><label class="form-label small mb-1">Sampai</label><input type="date" name="end_date" value="{{ $end }}" class="form-control form-control-sm"></div>
            <button class="btn btn-primary btn-sm">Tampilkan</button>
        </form>
        <a class="btn btn-light" href="/app/pharmacy/branches?start_date={{ $start }}&end_date={{ $end }}"><i class="bi bi-buildings"></i> Cabang</a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h2 class="card-title h6 mb-0">Ekspor laporan (outlet terpilih)</h2></div>
    <div class="card-body d-flex flex-wrap gap-2">
        @php($q = 'outlet_id='.$outletId.'&start_date='.$start.'&end_date='.$end)
        @foreach(['finance' => 'Keuangan', 'expiry' => 'Kedaluwarsa', 'inventory' => 'Persediaan', 'controlled' => 'Obat Terkontrol', 'branches' => 'Cabang'] as $key => $label)
            <div class="btn-group">
                <a class="btn btn-light btn-sm" href="/app/pharmacy/export/{{ $key }}/pdf?{{ $q }}"><i class="bi bi-file-pdf"></i> {{ $label }} PDF</a>
                <a class="btn btn-light btn-sm" href="/app/pharmacy/export/{{ $key }}/xlsx?{{ $q }}"><i class="bi bi-file-earmark-excel"></i> Excel</a>
            </div>
        @endforeach
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Omzet bersih</div><div class="fs-5 fw-semibold">Rp {{ number_format((float)($summary['net_revenue'] ?? 0),0,',','.') }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">HPP batch</div><div class="fs-5 fw-semibold">Rp {{ number_format((float)($summary['cogs'] ?? 0),0,',','.') }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Laba kotor</div><div class="fs-5 fw-semibold">Rp {{ number_format((float)($summary['gross_profit'] ?? 0),0,',','.') }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Laba bersih</div><div class="fs-5 fw-semibold">Rp {{ number_format((float)($summary['net_profit'] ?? 0),0,',','.') }}</div></div></div></div>
</div>

<div class="row g-app">
    <div class="col-xl-6"><div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Obat terlaris</h2></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Obat</th><th class="table-num">Qty</th><th class="table-num">Omzet</th><th class="table-num">Laba</th></tr></thead><tbody>
        @forelse($best as $row)<tr><td>{{ $row['name'] }}</td><td class="table-num">{{ $row['qty_sold'] }}</td><td class="table-num">Rp {{ number_format((float)$row['revenue'],0,',','.') }}</td><td class="table-num">Rp {{ number_format((float)$row['profit'],0,',','.') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-3">Belum ada penjualan.</td></tr>@endforelse
        </tbody></table></div></div></div>
    <div class="col-xl-6"><div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Mendekati kedaluwarsa ({{ implode('/', $near['thresholds'] ?? []) }} hari)</h2></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Obat</th><th>Batch</th><th>Expiry</th><th class="table-num">Hari</th><th class="table-num">Sisa</th></tr></thead><tbody>
        @forelse(array_slice($near['items'] ?? [], 0, 15) as $row)<tr><td>{{ $row['product_name'] }}</td><td>{{ $row['batch_number'] }}</td><td>{{ $row['expiry_date'] }}</td><td class="table-num">{{ $row['days_to_expiry'] }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['quantity_available'],3,',','.'),'0'),',') }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-3">Tidak ada batch.</td></tr>@endforelse
        </tbody></table></div></div></div>
    <div class="col-xl-6"><div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Slow moving 30 hari</h2></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Obat</th><th class="table-num">Stok</th><th class="table-num">Nilai</th></tr></thead><tbody>
        @forelse($slow as $row)<tr><td>{{ $row['name'] }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['stock'],3,',','.'),'0'),',') }}</td><td class="table-num">Rp {{ number_format((float)$row['value'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-3">Semua stok bergerak.</td></tr>@endforelse
        </tbody></table></div></div></div>
    <div class="col-xl-6"><div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Dead stock 90 hari</h2></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Obat</th><th class="table-num">Stok</th><th class="table-num">Nilai</th></tr></thead><tbody>
        @forelse($dead as $row)<tr><td>{{ $row['name'] }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['stock'],3,',','.'),'0'),',') }}</td><td class="table-num">Rp {{ number_format((float)$row['value'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-3">Tidak ada dead stock.</td></tr>@endforelse
        </tbody></table></div></div></div>
</div>

<div class="row g-app mt-4">
    <div class="col-xl-6">
        <div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Profit per kategori</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Kategori</th><th class="table-num">Qty</th><th class="table-num">Omzet</th><th class="table-num">HPP</th><th class="table-num">Laba</th><th class="table-num">Margin</th></tr></thead>
                <tbody>
                @forelse($profit['by_category'] ?? [] as $row)
                    <tr><td>{{ $row['category_name'] }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['qty_sold'],3,',','.'),'0'),',') }}</td><td class="table-num">Rp {{ number_format((float)$row['revenue'],0,',','.') }}</td><td class="table-num">Rp {{ number_format((float)$row['cogs'],0,',','.') }}</td><td class="table-num">Rp {{ number_format((float)$row['profit'],0,',','.') }}</td><td class="table-num">{{ number_format((float)$row['margin_percent'],2,',','.') }}%</td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada penjualan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card table-card"><div class="card-header"><h2 class="card-title h6 mb-0">Profit per obat (top 10)</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Obat</th><th class="table-num">Omzet</th><th class="table-num">HPP</th><th class="table-num">Laba</th><th class="table-num">Margin</th></tr></thead>
                <tbody>
                @forelse(array_slice($profit['by_medicine'] ?? [], 0, 10) as $row)
                    <tr><td>{{ $row['product_name'] }}<span class="d-block small text-muted">{{ $row['category_name'] }}</span></td><td class="table-num">Rp {{ number_format((float)$row['revenue'],0,',','.') }}</td><td class="table-num">Rp {{ number_format((float)$row['cogs'],0,',','.') }}</td><td class="table-num">Rp {{ number_format((float)$row['profit'],0,',','.') }}</td><td class="table-num">{{ number_format((float)$row['margin_percent'],2,',','.') }}%</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada penjualan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>

<div class="card table-card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center"><h2 class="card-title h6 mb-0">Rekap obat terkontrol (narkotika / psikotropika / prekursor)</h2><span class="small text-muted">Penerimaan {{ number_format((float)($controlled['totals']['purchase_quantity'] ?? 0),3,',','.') }} · Penyerahan {{ number_format((float)($controlled['totals']['dispensing_quantity'] ?? 0),3,',','.') }}</span></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Obat</th><th>Kelas</th><th class="table-num">Diterima</th><th class="table-num">Diserahkan</th><th class="table-num">Stok Tersedia</th><th class="table-num">Karantina</th></tr></thead>
        <tbody>
        @forelse($controlled['summary'] ?? [] as $row)
            <tr><td>{{ $row['product_name'] }}</td><td><span class="badge bg-danger">{{ $row['prescription_class'] }}</span></td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['purchased_quantity'],3,',','.'),'0'),',') }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['dispensed_quantity'],3,',','.'),'0'),',') }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['available_stock'],3,',','.'),'0'),',') }}</td><td class="table-num">{{ rtrim(rtrim(number_format((float)$row['quarantined_stock'],3,',','.'),'0'),',') }}</td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada mutasi obat terkontrol pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
