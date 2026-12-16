@extends('app.layout')
@section('title', 'CMS Analytics')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Analytics</li>
        </ol></nav>
        <h1 class="page-title">Analytics Landing &amp; Konten</h1>
        <p class="page-subtitle">Statistik kunjungan ringan halaman publik apotek (tanpa cookie iklan).</p>
    </div>
</div>

@include('app.cms.nav')

<div class="row g-app mb-4">
    <div class="col-6 col-xl-4"><div class="card kpi-card"><div class="kpi-top"><div><div class="kpi-label">Total kunjungan</div><div class="kpi-value">{{ number_format($totalViews) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-eye"></i></span></div></div></div>
    <div class="col-6 col-xl-4"><div class="card kpi-card"><div class="kpi-top"><div><div class="kpi-label">30 hari terakhir</div><div class="kpi-value">{{ number_format($views30) }}</div></div><span class="icon-box tone-success"><i class="bi bi-graph-up-arrow"></i></span></div></div></div>
    <div class="col-12 col-xl-4"><div class="card kpi-card"><div class="kpi-top"><div><div class="kpi-label">Hari ini</div><div class="kpi-value">{{ number_format($viewsToday) }}</div></div><span class="icon-box tone-cyan"><i class="bi bi-calendar-day"></i></span></div></div></div>
</div>

<div class="card mb-4">
    <div class="card-header"><h2 class="card-title h6 mb-0">Tren 14 hari</h2></div>
    <div class="card-body">
        <div class="d-flex align-items-end gap-2" style="height:160px">
            @foreach($daily as $day)
            @php($height = max(4, round($day['total'] / $maxDaily * 140)))
            <div class="flex-fill text-center" title="{{ $day['label'] }}: {{ $day['total'] }} kunjungan">
                <div class="mx-auto rounded-top" style="height:{{ $height }}px;background:#0f766e;min-width:10px;max-width:34px"></div>
                <div class="small text-muted mt-1" style="font-size:10px">{{ $day['label'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-app">
    <div class="col-xl-6">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Halaman terpopuler</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Path</th><th class="table-num">Kunjungan</th></tr></thead><tbody>
                @forelse($topPaths as $row)
                <tr><td class="small font-monospace">{{ $row->path }}</td><td class="table-num">{{ number_format($row->total) }}</td></tr>
                @empty
                <tr><td colspan="2" class="text-center text-muted py-4">Belum ada data kunjungan.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Artikel terpopuler</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Artikel</th><th class="table-num">Kunjungan</th></tr></thead><tbody>
                @forelse($topArticles as $row)
                <tr><td>{{ $row->article?->title ?? 'Artikel #'.$row->article_id }}</td><td class="table-num">{{ number_format($row->total) }}</td></tr>
                @empty
                <tr><td colspan="2" class="text-center text-muted py-4">Belum ada kunjungan artikel.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
    </div>
</div>
@endsection
