@extends('app.layout')
@section('title', 'CMS Media Library')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Media</li>
        </ol></nav>
        <h1 class="page-title">Media Library</h1>
        <p class="page-subtitle">Unggah gambar untuk cover artikel, banner, campaign, dan OG image. Maks 5 MB per file.</p>
    </div>
</div>

@include('app.cms.nav')

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="row g-app">
    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title h6 mb-0">Unggah media</h2></div>
            <div class="card-body">
                @if(auth()->user()->hasPermission('create-website'))
                <form method="POST" action="{{ route('cms.media.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">File gambar *</label>
                        <input type="file" name="file" accept="image/*" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Folder</label>
                        <input name="folder" class="form-control" value="{{ old('folder', 'umum') }}" maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alt text</label>
                        <input name="alt" class="form-control" value="{{ old('alt') }}" maxlength="255">
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-upload"></i> Unggah</button>
                </form>
                @else
                <p class="text-muted small mb-0">Anda hanya memiliki akses lihat.</p>
                @endif
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('cms.media') }}" class="d-flex flex-wrap gap-2">
                    <input name="q" class="form-control" placeholder="Cari nama / alt..." value="{{ request('q') }}">
                    <select name="folder" class="form-select" style="max-width:160px" onchange="this.form.submit()">
                        <option value="">Semua folder</option>
                        @foreach($folders as $folder)
                        <option value="{{ $folder }}" {{ request('folder') === $folder ? 'selected' : '' }}>{{ $folder }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">{{ $rows->total() }} media</h2></div>
            <div class="card-body">
                <div class="row g-3">
                    @forelse($rows as $m)
                    <div class="col-6 col-md-4 col-xxl-3">
                        <div class="card h-100">
                            <img src="{{ $m->url }}" alt="{{ $m->alt ?: $m->filename }}" class="card-img-top" style="height:130px;object-fit:cover" loading="lazy">
                            <div class="card-body p-2">
                                <div class="small fw-semibold text-truncate" title="{{ $m->filename }}">{{ $m->filename }}</div>
                                <div class="small text-muted text-truncate">/{{ $m->path }}</div>
                                <input class="form-control form-control-sm mt-1" readonly value="{{ $m->url }}" onclick="this.select()">
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <small class="text-muted">{{ $m->folder }} · {{ number_format($m->size / 1024, 0) }} KB</small>
                                    @if(auth()->user()->hasPermission('delete-website'))
                                    <form method="POST" action="{{ route('cms.media.destroy', $m) }}" onsubmit="return confirm('Hapus media ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="col-12 text-center text-muted py-5">Belum ada media diunggah.</div>
                    @endforelse
                </div>
            </div>
            @if($rows->hasPages())<div class="table-footer">{{ $rows->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection
