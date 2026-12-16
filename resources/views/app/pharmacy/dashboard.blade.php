@extends('app.layout')
@section('title','Dashboard Farmasi')
@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active">Farmasi</li>
            </ol>
        </nav>
        <h1 class="page-title">Dashboard Farmasi</h1>
        <p class="page-subtitle">Ringkasan obat, batch FEFO, resep, racikan, dan keuangan farmasi.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach(auth()->user()->accessibleOutlets()->get(['id','name']) as $o)
                    <option value="{{ $o->id }}" @selected((int)request('outlet_id') === $o->id || ($outletId === $o->id && !request('outlet_id')))>{{ $o->name }}</option>
                @endforeach
            </select>
        </form>
        <a class="btn btn-primary" href="/app/pharmacy/prescriptions"><i class="bi bi-file-medical"></i> Resep</a>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="row g-app mb-4">
    <div class="col-6 col-xl-3"><div class="card kpi-card"><div class="kpi-top"><div><div class="kpi-label">Omzet Bersih Bulan Ini</div><div class="kpi-value">Rp {{ number_format((float)($summary['net_revenue'] ?? 0), 0, ',', '.') }}</div></div><span class="icon-box tone-success"><i class="bi bi-cash-coin"></i></span></div><div class="kpi-foot"><span>Laba kotor Rp {{ number_format((float)($summary['gross_profit'] ?? 0), 0, ',', '.') }}</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><div class="kpi-top"><div><div class="kpi-label">Obat Terdaftar</div><div class="kpi-value">{{ number_format($counts['medicines']) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-capsule-pill"></i></span></div><div class="kpi-foot"><span>{{ number_format($counts['batches']) }} batch/lot</span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><div class="kpi-top"><div><div class="kpi-label">Resep Menunggu Verifikasi</div><div class="kpi-value">{{ number_format($counts['pending_rx']) }}</div></div><span class="icon-box tone-warning"><i class="bi bi-file-medical"></i></span></div><div class="kpi-foot"><span><a href="/app/pharmacy/prescriptions">Buka resep</a></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><div class="kpi-top"><div><div class="kpi-label">Racikan Draft</div><div class="kpi-value">{{ number_format($counts['pending_compounding']) }}</div></div><span class="icon-box tone-info"><i class="bi bi-eyedropper"></i></span></div><div class="kpi-foot"><span><a href="/app/pharmacy/compounding">Buka racikan</a></span></div></div></div>
</div>

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header d-flex justify-content-between align-items-center"><h2 class="card-title h6 mb-0">Batch mendekati kedaluwarsa</h2><a class="btn btn-light btn-sm" href="/app/pharmacy/expiration">Laporan lengkap</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Obat</th><th>Batch</th><th>Kedaluwarsa</th><th class="table-num">Sisa</th><th class="table-num">Nilai</th></tr></thead>
                    <tbody>
                    @forelse(array_slice($near['items'] ?? [], 0, 10) as $item)
                        <tr>
                            <td>{{ $item['product_name'] ?? '-' }}</td>
                            <td>{{ $item['batch_number'] }}</td>
                            <td>{{ $item['expiry_date'] }} <span class="badge bg-{{ $item['days_to_expiry'] <= 30 ? 'danger' : ($item['days_to_expiry'] <= 90 ? 'warning' : 'secondary') }}">{{ $item['days_to_expiry'] }} hari</span></td>
                            <td class="table-num">{{ rtrim(rtrim(number_format((float)$item['quantity_available'], 3, ',', '.'), '0'), ',') }}</td>
                            <td class="table-num">Rp {{ number_format((float)$item['value'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada batch mendekati kedaluwarsa.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Batch terbaru</h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Produk</th><th>Batch</th><th class="table-num">Tersedia</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($recentBatches as $b)
                        <tr>
                            <td>{{ $b->product?->name ?? '-' }}</td>
                            <td>{{ $b->batch_number }}</td>
                            <td class="table-num">{{ rtrim(rtrim(number_format((float)$b->quantity_available, 3, ',', '.'), '0'), ',') }}</td>
                            <td><span class="status-badge {{ $b->status === 'active' ? ($b->isExpired() ? 'status-danger' : 'status-success') : 'status-warning' }}">{{ $b->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada batch.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header"><h2 class="card-title h6 mb-0">Akses cepat</h2></div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a class="btn btn-light btn-sm" href="/app/pharmacy/medicines"><i class="bi bi-capsule"></i> Katalog Obat</a>
                <a class="btn btn-light btn-sm" href="/app/pharmacy/batches"><i class="bi bi-boxes"></i> Batch</a>
                <a class="btn btn-light btn-sm" href="/app/pharmacy/prescriptions"><i class="bi bi-file-medical"></i> Resep</a>
                <a class="btn btn-light btn-sm" href="/app/pharmacy/compounding"><i class="bi bi-eyedropper"></i> Racikan</a>
                <a class="btn btn-light btn-sm" href="/app/pharmacy/finance"><i class="bi bi-graph-up-arrow"></i> Keuangan</a>
                <a class="btn btn-light btn-sm" href="/app/pharmacy/inventory"><i class="bi bi-clipboard-data"></i> Inventaris</a>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header"><h2 class="card-title h6 mb-0">Semua Modul Farmasi</h2></div>
    <div class="card-body">
        <div class="row g-2">
            @php($modules = [
                ['Overview', '/app/pharmacy', 'bi-speedometer2', 'Ringkasan farmasi'],
                ['POS Farmasi', '/app/pharmacy/pos', 'bi-upc-scan', 'Kasir resep & FEFO'],
                ['Obat', '/app/pharmacy/medicines', 'bi-capsule-pill', 'Katalog & klasifikasi'],
                ['Inventory', '/app/pharmacy/inventory', 'bi-clipboard-data', 'Stok batch & valuasi'],
                ['Batch', '/app/pharmacy/batches', 'bi-boxes', 'Lot, karantina, adjust'],
                ['Expiration', '/app/pharmacy/expiration', 'bi-calendar-x', 'Peringatan kedaluwarsa'],
                ['Purchases', '/app/pharmacy/purchases', 'bi-box-arrow-in-down', 'PO & penerimaan batch'],
                ['Suppliers', '/app/suppliers-list', 'bi-truck', 'Master supplier'],
                ['Prescriptions', '/app/pharmacy/prescriptions', 'bi-file-medical', 'Resep & dokumen'],
                ['Compounding', '/app/pharmacy/compounding', 'bi-eyedropper', 'Racikan'],
                ['Pelanggan', '/app/customers-list', 'bi-people', 'Data pelanggan'],
                ['Returns', '/app/pharmacy/returns', 'bi-arrow-counterclockwise', 'Retur batch'],
                ['Finance', '/app/pharmacy/finance', 'bi-graph-up-arrow', 'HPP, laba, BEP'],
                ['Reports', '/app/pharmacy/reports', 'bi-file-earmark-bar-graph', 'Ekspor PDF/Excel'],
                ['Branches', '/app/pharmacy/branches', 'bi-buildings', 'Perbandingan cabang'],
                ['Users', '/app/team/users', 'bi-people', 'Pengguna & role'],
                ['Settings', '/app/pharmacy/settings', 'bi-sliders', 'Ambang expiry & resep'],
            ])
            @foreach($modules as [$label, $url, $icon, $desc])
                <div class="col-6 col-md-4 col-xl-3">
                    <a class="d-flex align-items-center gap-2 p-2 border rounded text-decoration-none h-100" href="{{ $url }}">
                        <span class="icon-box tone-primary"><i class="bi {{ $icon }}"></i></span>
                        <span><strong class="d-block text-dark">{{ $label }}</strong><small class="text-muted">{{ $desc }}</small></span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
