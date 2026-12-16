@extends('app.layout')
@section('title', 'CMS Banner & Announcement')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Banner</li>
        </ol></nav>
        <h1 class="page-title">Banner &amp; Announcement</h1>
        <p class="page-subtitle">Banner pengumuman di atas header, banner landing, atau popup informasi yang dapat dijadwalkan.</p>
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
            <div class="card-header"><h2 class="card-title h6 mb-0">Daftar banner</h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Judul</th><th>Posisi</th><th>Periode</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse($rows as $r)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $r->title }}</div>
                                <small class="text-muted">{{ \Illuminate\Support\Str::limit($r->subtitle, 70) }}</small>
                            </td>
                            <td><span class="badge bg-info">{{ $r->position }}</span></td>
                            <td class="small text-muted">
                                {{ $r->starts_at?->format('d M Y') ?? 'kapan saja' }} – {{ $r->ends_at?->format('d M Y') ?? 'tanpa batas' }}
                            </td>
                            <td>{!! $r->is_active ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' !!}</td>
                            <td class="col-actions text-end text-nowrap">
                                @if(auth()->user()->hasPermission('edit-website'))
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.banners', ['edit' => $r->id]) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('delete-website'))
                                <form method="POST" action="{{ route('cms.banners.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus banner ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada banner.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">{{ $editing ? 'Ubah banner' : 'Tambah banner' }}</h2></div>
            <div class="card-body">
                @if($editing || auth()->user()->hasPermission('create-website'))
                <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('cms.banners.update', $editing) : route('cms.banners.store') }}">
                    @csrf @if($editing) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label">Judul *</label>
                        <input name="title" class="form-control" value="{{ old('title', $editing?->title) }}" maxlength="200" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subjudul</label>
                        <textarea name="subtitle" rows="2" maxlength="500" class="form-control">{{ old('subtitle', $editing?->subtitle) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Posisi *</label>
                        <select name="position" class="form-select" required>
                            @foreach(['announcement' => 'Announcement (bar atas)', 'landing' => 'Banner di landing', 'popup' => 'Popup'] as $val => $label)
                            <option value="{{ $val }}" {{ old('position', $editing?->position ?? 'announcement') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Gambar (upload)</label>
                        <input type="file" name="image_file" accept="image/*" class="form-control">
                        <input type="hidden" name="image" value="{{ old('image', $editing?->image) }}">
                        @if($editing?->image)<div class="mt-2"><img src="{{ $editing->image }}" alt="" style="height:60px;object-fit:cover" class="rounded"></div>@endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL tautan</label>
                        <input name="link_url" class="form-control" value="{{ old('link_url', $editing?->link_url) }}" maxlength="500">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Mulai tampil</label>
                            <input type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at', optional($editing?->starts_at)->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Selesai tampil</label>
                            <input type="datetime-local" name="ends_at" class="form-control" value="{{ old('ends_at', optional($editing?->ends_at)->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Urutan</label>
                            <input type="number" name="sort_order" min="0" max="9999" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}">
                        </div>
                        <div class="col-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="bannerActive" name="is_active" value="1" {{ old('is_active', $editing?->is_active ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="bannerActive">Aktif</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? 'Simpan' : 'Tambah' }}</button>
                    @if($editing)<a href="{{ route('cms.banners') }}" class="btn btn-light">Batal</a>@endif
                </form>
                @else
                <p class="text-muted small mb-0">Anda hanya memiliki akses lihat.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
