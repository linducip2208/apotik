@extends('app.layout')
@section('title', 'CMS Website')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">CMS Website</li>
        </ol></nav>
        <h1 class="page-title">CMS Website &amp; Landing Page</h1>
        <p class="page-subtitle">Kelola konten landing page publik apotek, artikel, halaman, fitur, testimoni, dan FAQ.</p>
    </div>
</div>

@include('app.cms.nav')

<div class="row g-app mb-4">
    <div class="col-6 col-xl-3">
        <div class="card kpi-card">
            <div class="kpi-top">
                <div class="min-w-0"><div class="kpi-label">Fitur landing</div><div class="kpi-value">{{ number_format($counts['features']) }}</div></div>
                <span class="icon-box tone-primary"><i class="bi bi-stars"></i></span>
            </div>
            <div class="kpi-foot"><a href="{{ route('cms.features') }}">Kelola fitur</a></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card">
            <div class="kpi-top">
                <div class="min-w-0"><div class="kpi-label">Artikel terbit</div><div class="kpi-value">{{ number_format($counts['published_articles']) }}/{{ number_format($counts['articles']) }}</div></div>
                <span class="icon-box tone-success"><i class="bi bi-journal-richtext"></i></span>
            </div>
            <div class="kpi-foot"><a href="{{ route('cms.articles') }}">Kelola artikel</a></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card">
            <div class="kpi-top">
                <div class="min-w-0"><div class="kpi-label">Halaman statis</div><div class="kpi-value">{{ number_format($counts['pages']) }}</div></div>
                <span class="icon-box tone-info"><i class="bi bi-file-earmark-text"></i></span>
            </div>
            <div class="kpi-foot"><a href="{{ route('cms.pages') }}">Kelola halaman</a></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card">
            <div class="kpi-top">
                <div class="min-w-0"><div class="kpi-label">Testimoni &amp; FAQ</div><div class="kpi-value">{{ number_format($counts['testimonials']) }} / {{ number_format($counts['faqs']) }}</div></div>
                <span class="icon-box tone-purple"><i class="bi bi-chat-quote"></i></span>
            </div>
            <div class="kpi-foot"><a href="{{ route('cms.testimonials') }}">Testimoni</a> · <a href="{{ route('cms.faqs') }}">FAQ</a></div>
        </div>
    </div>
</div>

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h2 class="card-title h6 mb-0">Artikel terbaru</h2>
                <a class="btn btn-light btn-sm" href="{{ route('cms.articles') }}">Semua artikel</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Judul</th><th>Status</th><th>Diperbarui</th><th></th></tr></thead>
                    <tbody>
                        @forelse($recentArticles as $article)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $article->title }}</div>
                                <small class="text-muted">{{ $article->category->name ?? 'Tanpa kategori' }}</small>
                            </td>
                            <td>
                                @if($article->status === 'published')
                                    <span class="badge bg-success">Terbit</span>
                                @else
                                    <span class="badge bg-secondary">Draft</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $article->updated_at?->format('d M Y H:i') }}</td>
                            <td class="text-end">
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.articles.edit', $article->slug) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada artikel.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title h6 mb-0">Akses cepat</h2></div>
            <div class="card-body d-flex flex-column gap-2">
                <a class="btn btn-light text-start" href="{{ route('cms.landing') }}"><i class="bi bi-layout-text-window"></i> Edit hero, CTA, kontak &amp; footer landing</a>
                @if(auth()->user()->hasPermission('create-website'))
                <a class="btn btn-light text-start" href="{{ route('cms.articles.create') }}"><i class="bi bi-plus-lg"></i> Tulis artikel baru</a>
                <a class="btn btn-light text-start" href="{{ route('cms.pages.create') }}"><i class="bi bi-plus-lg"></i> Buat halaman statis</a>
                @endif
                <a class="btn btn-light text-start" href="{{ url('/') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka landing page publik</a>
                <a class="btn btn-light text-start" href="{{ route('cms.export') }}"><i class="bi bi-download"></i> Export Backup CMS (JSON)</a>
                @if(auth()->user()->hasPermission('edit-website'))
                <form method="POST" action="{{ route('cms.import') }}" enctype="multipart/form-data" class="d-flex gap-2">
                    @csrf
                    <input type="file" name="file" accept=".json,application/json" class="form-control form-control-sm" required>
                    <button class="btn btn-sm btn-light text-nowrap" type="submit" onclick="return confirm('Import backup CMS? Data dengan kunci sama akan ditimpa.')"><i class="bi bi-upload"></i> Import</button>
                </form>
                @endif
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Halaman terbaru</h2></div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($recentPages as $page)
                    <div class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $page->title }}</div>
                            <small class="text-muted">{{ $page->status === 'published' ? 'Terbit' : 'Draft' }} · /halaman/{{ $page->slug }}</small>
                        </div>
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.pages.edit', $page->slug) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                    </div>
                    @empty
                    <div class="list-group-item text-center text-muted py-3">Belum ada halaman.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
