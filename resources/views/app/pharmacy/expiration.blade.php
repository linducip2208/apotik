@extends('app.layout')
@section('title','Kedaluwarsa Obat')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Kedaluwarsa</li></ol>
        <h1 class="page-title">Pemantauan Kedaluwarsa</h1>
        <p class="page-subtitle">Ambang peringatan: {{ implode(', ', $thresholds) }} hari. Nilai kerugian kedaluwarsa: Rp {{ number_format((float)$expired, 0, ',', '.') }}</p>
    </div>
    <div class="page-actions">
        <form method="GET"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach(auth()->user()->accessibleOutlets()->get(['id','name']) as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></form>
    </div>
</div>

<div class="row g-app mb-4">
    @foreach($thresholds as $t)
        <div class="col-6 col-xl-2"><div class="card"><div class="card-body"><div class="text-muted small">&le; {{ $t }} hari</div><div class="fs-4 fw-semibold">{{ count($report['buckets'][$t] ?? []) }}</div></div></div></div>
    @endforeach
</div>

<div class="card table-card">
    <div class="card-header"><h2 class="card-title h6 mb-0">Batch mendekati kedaluwarsa</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Obat</th><th>Batch</th><th>Kedaluwarsa</th><th class="table-num">Hari</th><th class="table-num">Sisa</th><th class="table-num">Nilai persediaan</th><th>Bucket</th></tr></thead>
            <tbody>
            @forelse($report['items'] ?? [] as $item)
                <tr>
                    <td>{{ $item['product_name'] ?? '-' }}</td>
                    <td>{{ $item['batch_number'] }}</td>
                    <td>{{ $item['expiry_date'] }}</td>
                    <td class="table-num">{{ $item['days_to_expiry'] }}</td>
                    <td class="table-num">{{ rtrim(rtrim(number_format((float)$item['quantity_available'],3,',','.'),'0'),',') }}</td>
                    <td class="table-num">Rp {{ number_format((float)$item['value'],0,',','.') }}</td>
                    <td><span class="badge bg-{{ $item['days_to_expiry'] <= 30 ? 'danger' : ($item['days_to_expiry'] <= 90 ? 'warning' : 'secondary') }}">&le; {{ $item['bucket'] }} hari</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada batch dalam ambang peringatan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
