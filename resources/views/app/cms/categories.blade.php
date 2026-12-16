@extends('app.layout')
@section('title', 'CMS Kategori Artikel')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Kategori Artikel</li>
        </ol></nav>
        <h1 class="page-title">Kategori Artikel</h1>
        <p class="page-subtitle">Kelompokkan artikel apotek agar mudah ditemukan di halaman publik.</p>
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
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Daftar kategori</h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Urutan</th><th>Nama</th><th>Slug</th><th>Artikel</th><th></th></tr></thead>
                    <tbody>
                        @forelse($rows as $r)
                        <tr>
                            <td class="table-num">{{ $r->sort_order }}</td>
                            <td>
                                <div class="fw-semibold">{{ $r->name }}</div>
                                <small class="text-muted">{{ \Illuminate\Support\Str::limit($r->description, 70) }}</small>
                            </td>
                            <td class="small text-muted">{{ $r->slug }}</td>
                            <td class="table-num">{{ $r->articles_count }}</td>
                            <td class="col-actions text-end text-nowrap">
                                @if(auth()->user()->hasPermission('edit-website'))
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.categories', ['edit' => $r->id]) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('delete-website'))
                                <form method="POST" action="{{ route('cms.categories.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">{{ $editing ? 'Ubah kategori' : 'Tambah kategori' }}</h2></div>
            <div class="card-body">
                @if($editing || auth()->user()->hasPermission('create-website'))
                <form method="POST" action="{{ $editing ? route('cms.categories.update', $editing) : route('cms.categories.store') }}">
                    @csrf @if($editing) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label">Nama *</label>
                        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $editing?->name) }}" maxlength="120" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $editing?->slug) }}" maxlength="150" placeholder="otomatis dari nama">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="2" maxlength="500" class="form-control">{{ old('description', $editing?->description) }}</textarea>
                    </div>
                    <div class="mb-3" style="max-width:160px">
                        <label class="form-label">Urutan</label>
                        <input type="number" name="sort_order" min="0" max="9999" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? 'Simpan' : 'Tambah' }}</button>
                    @if($editing)<a href="{{ route('cms.categories') }}" class="btn btn-light">Batal</a>@endif
                </form>
                @else
                <p class="text-muted small mb-0">Anda hanya memiliki akses lihat untuk fitur ini.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
