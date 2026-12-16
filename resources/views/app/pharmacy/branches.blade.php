@extends('app.layout')
@section('title','Cabang Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Cabang</li></ol>
        <h1 class="page-title">Perbandingan Cabang</h1>
        <p class="page-subtitle">Kinerja omzet, HPP batch, laba kotor, biaya, dan laba bersih tiap outlet yang dapat Anda akses.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
            <div><label class="form-label small mb-1">Mulai</label><input type="date" name="start_date" value="{{ $start }}" class="form-control form-control-sm"></div>
            <div><label class="form-label small mb-1">Sampai</label><input type="date" name="end_date" value="{{ $end }}" class="form-control form-control-sm"></div>
            <button class="btn btn-primary btn-sm">Tampilkan</button>
        </form>
        <a class="btn btn-light" href="/app/pharmacy/export/branches/pdf?start_date={{ $start }}&end_date={{ $end }}"><i class="bi bi-file-pdf"></i> PDF</a>
        <a class="btn btn-light" href="/app/pharmacy/export/branches/xlsx?start_date={{ $start }}&end_date={{ $end }}"><i class="bi bi-file-earmark-excel"></i> Excel</a>
    </div>
</div>

<div class="card table-card">
    <div class="card-header"><h2 class="card-title h6 mb-0">Perbandingan outlet {{ $start }} s/d {{ $end }}</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Cabang</th><th class="table-num">Omzet Bersih</th><th class="table-num">HPP Batch</th><th class="table-num">Laba Kotor</th><th class="table-num">Margin</th><th class="table-num">Biaya</th><th class="table-num">Laba Bersih</th><th class="table-num">Valuasi Stok</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $outlets[$row['outlet_id']]->name ?? ('Outlet #'.$row['outlet_id']) }}</strong></td>
                    <td class="table-num">Rp {{ number_format((float)$row['net_revenue'],0,',','.') }}</td>
                    <td class="table-num">Rp {{ number_format((float)$row['cogs'],0,',','.') }}</td>
                    <td class="table-num">Rp {{ number_format((float)$row['gross_profit'],0,',','.') }}</td>
                    <td class="table-num">{{ number_format((float)$row['gross_margin_percent'],2,',','.') }}%</td>
                    <td class="table-num">Rp {{ number_format((float)$row['operating_expenses'],0,',','.') }}</td>
                    <td class="table-num fw-semibold">Rp {{ number_format((float)$row['net_profit'],0,',','.') }}</td>
                    <td class="table-num">Rp {{ number_format((float)$row['inventory_valuation'],0,',','.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data cabang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
