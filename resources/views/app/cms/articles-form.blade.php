@extends('app.layout')
@section('title', $article->exists ? 'Ubah Artikel' : 'Tulis Artikel')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.articles') }}">Artikel</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $article->exists ? 'Ubah' : 'Tulis' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $article->exists ? 'Ubah Artikel' : 'Tulis Artikel Baru' }}</h1>
        <p class="page-subtitle">Konten disanitasi otomatis; tag HTML dasar seperti paragraf, heading, daftar, tautan, dan tabel didukung.</p>
    </div>
    <div class="page-actions">
        @if($article->exists)
        <a class="btn btn-light" href="{{ route('cms.articles.preview', $article->slug) }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i> Preview</a>
        @endif
        @if($article->exists && $article->isVisible())
        <a class="btn btn-light" href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Lihat Publik</a>
        @endif
    </div>
</div>

@include('app.cms.nav')

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div class="small"><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $article->exists ? route('cms.articles.update', $article->slug) : route('cms.articles.store') }}">
    @csrf @if($article->exists) @method('PUT') @endif
    <div class="row g-app">
        <div class="col-xl-8">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Judul artikel *</label>
                        <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $article->title) }}" maxlength="200" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug URL</label>
                        <input name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $article->slug) }}" maxlength="220" placeholder="otomatis dari judul bila kosong">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ringkasan (excerpt)</label>
                        <textarea name="excerpt" rows="2" maxlength="500" class="form-control">{{ old('excerpt', $article->excerpt) }}</textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Isi artikel (HTML) *</label>
                        <textarea name="content" rows="18" class="form-control font-monospace @error('content') is-invalid @enderror" required>{{ old('content', $article->content) }}</textarea>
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
                            <input name="seo_title" class="form-control" value="{{ old('seo_title', $article->seo_title) }}" maxlength="200">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">OG image URL</label>
                            <input name="og_image" class="form-control" value="{{ old('og_image', $article->og_image) }}" maxlength="500">
                        </div>
                        <div class="col-12">
                            <label class="form-label">SEO description</label>
                            <textarea name="seo_description" rows="2" maxlength="500" class="form-control">{{ old('seo_description', $article->seo_description) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Upload OG image</label>
                            <input type="file" name="og_file" accept="image/*" class="form-control">
                            <div class="form-text">Maks 5 MB; disimpan ke Media Library.</div>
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
                            <option value="draft" {{ old('status', $article->status ?? 'draft') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="review" {{ old('status', $article->status ?? 'draft') === 'review' ? 'selected' : '' }}>Menunggu Review</option>
                            <option value="published" {{ old('status', $article->status ?? 'draft') === 'published' ? 'selected' : '' }}>Terbit</option>
                            <option value="archived" {{ old('status', $article->status ?? 'draft') === 'archived' ? 'selected' : '' }}>Arsip</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal terbit</label>
                        <input type="datetime-local" name="published_at" class="form-control @error('published_at') is-invalid @enderror" value="{{ old('published_at', optional($article->published_at)->format('Y-m-d\TH:i')) }}">
                        @error('published_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Kosongkan untuk otomatis saat status Terbit.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="category_id" class="form-select">
                            <option value="">— Tanpa kategori —</option>
                            @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('category_id', $article->category_id) === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cover image URL</label>
                        <input name="cover" class="form-control @error('cover') is-invalid @enderror" value="{{ old('cover', $article->cover) }}" maxlength="500" placeholder="https://... atau /assets/...">
                        @error('cover')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Atau upload cover</label>
                        <input type="file" name="cover_file" accept="image/*" class="form-control">
                        <div class="form-text">Maks 5 MB; otomatis mengisi URL cover.</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Urutan</label>
                        <input type="number" name="sort_order" min="0" max="9999" class="form-control" value="{{ old('sort_order', $article->sort_order ?? 0) }}">
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 mb-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $article->exists ? 'Simpan Artikel' : 'Buat Artikel' }}</button>
                <a href="{{ route('cms.articles') }}" class="btn btn-light">Batal</a>
            </div>
            @if($article->exists)
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title h6 mb-0">Workflow Review</h2></div>
                <div class="card-body">
                    <div class="small mb-2">Status: <strong>{{ $article->status }}</strong>
                        @if($article->submitted_at)<span class="d-block text-muted">Diajukan: {{ $article->submitted_at->format('d M Y H:i') }}</span>@endif
                        @if($article->reviewed_at)<span class="d-block text-muted">Direview: {{ $article->reviewed_at->format('d M Y H:i') }}</span>@endif
                        @if($article->review_note)<span class="d-block text-danger mt-1">Catatan: {{ $article->review_note }}</span>@endif
                    </div>
                    @if(auth()->user()->hasPermission('edit-website'))
                        @if($article->status !== 'published' && $article->status !== 'review')
                        <form method="POST" action="{{ route('cms.articles.submit', $article->slug) }}" class="mb-2">@csrf<button class="btn btn-light btn-sm w-100" type="submit"><i class="bi bi-send"></i> Ajukan Review</button></form>
                        @endif
                        @if($article->status === 'review')
                        <form method="POST" action="{{ route('cms.articles.approve', $article->slug) }}" class="mb-2">
                            @csrf
                            <input name="review_note" class="form-control form-control-sm mb-2" placeholder="Catatan persetujuan (opsional)">
                            <button class="btn btn-success btn-sm w-100" type="submit"><i class="bi bi-check2-circle"></i> Setujui &amp; Terbitkan</button>
                        </form>
                        <form method="POST" action="{{ route('cms.articles.reject', $article->slug) }}">
                            @csrf
                            <input name="review_note" class="form-control form-control-sm mb-2" placeholder="Alasan penolakan *" required>
                            <button class="btn btn-outline-danger btn-sm w-100" type="submit"><i class="bi bi-x-circle"></i> Tolak ke Draft</button>
                        </form>
                        @endif
                    @endif
                </div>
            </div>
            @endif
            @if($article->exists && isset($revisions) && $revisions->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title h6 mb-0">Riwayat revisi</h2></div>
                <div class="list-group list-group-flush">
                    @foreach($revisions as $rev)
                    <div class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <div class="small"><span class="fw-semibold">{{ $rev->action }}</span><br><span class="text-muted">{{ $rev->created_at?->format('d M Y H:i') }}</span></div>
                        @if(auth()->user()->hasPermission('edit-website'))
                        <form method="POST" action="{{ route('cms.articles.restore', [$article->slug, $rev]) }}" onsubmit="return confirm('Pulihkan artikel ke revisi ini?')">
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
