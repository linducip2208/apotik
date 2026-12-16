@extends('app.layout')
@section('title', $page->exists ? 'Ubah Halaman' : 'Buat Halaman')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.pages') }}">Halaman</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $page->exists ? 'Ubah' : 'Buat' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $page->exists ? 'Ubah Halaman' : 'Buat Halaman Statis' }}</h1>
        <p class="page-subtitle">Halaman yang diterbitkan akan otomatis tercantum di footer landing page.</p>
    </div>
    <div class="page-actions">
        @if($page->exists)
        <a class="btn btn-light" href="{{ route('cms.pages.preview', $page->slug) }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i> Preview</a>
        @endif
        @if($page->exists && $page->isVisible())
        <a class="btn btn-light" href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Lihat Publik</a>
        @endif
    </div>
</div>

@include('app.cms.nav')

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div class="small"><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $page->exists ? route('cms.pages.update', $page->slug) : route('cms.pages.store') }}">
    @csrf @if($page->exists) @method('PUT') @endif
    <div class="row g-app">
        <div class="col-xl-8">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Judul halaman *</label>
                        <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $page->title) }}" maxlength="200" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug URL</label>
                        <input name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $page->slug) }}" maxlength="220" placeholder="otomatis dari judul bila kosong">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ringkasan (excerpt)</label>
                        <textarea name="excerpt" rows="2" maxlength="500" class="form-control">{{ old('excerpt', $page->excerpt) }}</textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Isi halaman (HTML) *</label>
                        <textarea name="content" rows="18" class="form-control font-monospace @error('content') is-invalid @enderror" required>{{ old('content', $page->content) }}</textarea>
                        @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title h6 mb-0">SEO</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">SEO title</label>
                            <input name="seo_title" class="form-control" value="{{ old('seo_title', $page->seo_title) }}" maxlength="200">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">OG image URL</label>
                            <input name="og_image" class="form-control" value="{{ old('og_image', $page->og_image) }}" maxlength="500">
                        </div>
                        <div class="col-12">
                            <label class="form-label">SEO description</label>
                            <textarea name="seo_description" rows="2" maxlength="500" class="form-control">{{ old('seo_description', $page->seo_description) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Upload OG image</label>
                            <input type="file" name="og_file" accept="image/*" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title h6 mb-0">Publikasi</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select name="status" class="form-select" required>
                            <option value="draft" {{ old('status', $page->status ?? 'draft') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="review" {{ old('status', $page->status ?? 'draft') === 'review' ? 'selected' : '' }}>Menunggu Review</option>
                            <option value="published" {{ old('status', $page->status ?? 'draft') === 'published' ? 'selected' : '' }}>Terbit</option>
                            <option value="archived" {{ old('status', $page->status ?? 'draft') === 'archived' ? 'selected' : '' }}>Arsip</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal terbit</label>
                        <input type="datetime-local" name="published_at" class="form-control @error('published_at') is-invalid @enderror" value="{{ old('published_at', optional($page->published_at)->format('Y-m-d\TH:i')) }}">
                        @error('published_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Urutan</label>
                        <input type="number" name="sort_order" min="0" max="9999" class="form-control" value="{{ old('sort_order', $page->sort_order ?? 0) }}">
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 mb-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $page->exists ? 'Simpan Halaman' : 'Buat Halaman' }}</button>
                <a href="{{ route('cms.pages') }}" class="btn btn-light">Batal</a>
            </div>
            @if($page->exists)
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title h6 mb-0">Workflow Review</h2></div>
                <div class="card-body">
                    <div class="small mb-2">Status: <strong>{{ $page->status }}</strong>
                        @if($page->submitted_at)<span class="d-block text-muted">Diajukan: {{ $page->submitted_at->format('d M Y H:i') }}</span>@endif
                        @if($page->reviewed_at)<span class="d-block text-muted">Direview: {{ $page->reviewed_at->format('d M Y H:i') }}</span>@endif
                        @if($page->review_note)<span class="d-block text-danger mt-1">Catatan: {{ $page->review_note }}</span>@endif
                    </div>
                    @if(auth()->user()->hasPermission('edit-website'))
                        @if($page->status !== 'published' && $page->status !== 'review')
                        <form method="POST" action="{{ route('cms.pages.submit', $page->slug) }}" class="mb-2">@csrf<button class="btn btn-light btn-sm w-100" type="submit"><i class="bi bi-send"></i> Ajukan Review</button></form>
                        @endif
                        @if($page->status === 'review')
                        <form method="POST" action="{{ route('cms.pages.approve', $page->slug) }}" class="mb-2">
                            @csrf
                            <input name="review_note" class="form-control form-control-sm mb-2" placeholder="Catatan persetujuan (opsional)">
                            <button class="btn btn-success btn-sm w-100" type="submit"><i class="bi bi-check2-circle"></i> Setujui &amp; Terbitkan</button>
                        </form>
                        <form method="POST" action="{{ route('cms.pages.reject', $page->slug) }}">
                            @csrf
                            <input name="review_note" class="form-control form-control-sm mb-2" placeholder="Alasan penolakan *" required>
                            <button class="btn btn-outline-danger btn-sm w-100" type="submit"><i class="bi bi-x-circle"></i> Tolak ke Draft</button>
                        </form>
                        @endif
                    @endif
                </div>
            </div>
            @endif
            @if($page->exists && isset($revisions) && $revisions->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title h6 mb-0">Riwayat revisi</h2></div>
                <div class="list-group list-group-flush">
                    @foreach($revisions as $rev)
                    <div class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <div class="small"><span class="fw-semibold">{{ $rev->action }}</span><br><span class="text-muted">{{ $rev->created_at?->format('d M Y H:i') }}</span></div>
                        @if(auth()->user()->hasPermission('edit-website'))
                        <form method="POST" action="{{ route('cms.pages.restore', [$page->slug, $rev]) }}" onsubmit="return confirm('Pulihkan halaman ke revisi ini?')">
                            @csrf
                            <button class="btn btn-light btn-sm" type="submit">Pulihkan</button>
                        </form>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</form>
@endsection
