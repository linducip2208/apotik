@extends('app.layout')
@section('title', 'CMS Menu Builder')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Menu</li>
        </ol></nav>
        <h1 class="page-title">Menu Builder</h1>
        <p class="page-subtitle">Atur tautan menu header dan footer landing page.</p>
    </div>
</div>

@include('app.cms.nav')

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card mb-4">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        @foreach($menus as $menu)
        <a class="btn btn-sm {{ $selectedMenu && $selectedMenu->id === $menu->id ? 'btn-primary' : 'btn-light' }}" href="{{ route('cms.menus', ['location' => $menu->location]) }}">{{ $menu->name }} <span class="opacity-75">({{ $menu->location }})</span></a>
        @endforeach
    </div>
</div>

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Item menu {{ $selectedMenu?->name }}</h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Urutan</th><th>Label</th><th>URL</th><th>Target</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr>
                            <td class="table-num">{{ $item->sort_order }}</td>
                            <td class="fw-semibold">{{ $item->label }}</td>
                            <td class="small text-muted">{{ $item->url }}</td>
                            <td class="small">{{ $item->target }}</td>
                            <td>{!! $item->is_active ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' !!}</td>
                            <td class="col-actions text-end text-nowrap">
                                @if(auth()->user()->hasPermission('edit-website'))
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.menus', ['location' => $selectedMenu?->location, 'edit' => $item->id]) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('delete-website'))
                                <form method="POST" action="{{ route('cms.menus.items.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus item menu ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada item menu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">{{ $editing ? 'Ubah item menu' : 'Tambah item menu' }}</h2></div>
            <div class="card-body">
                @if($editing || auth()->user()->hasPermission('create-website'))
                <form method="POST" action="{{ $editing ? route('cms.menus.items.update', $editing) : route('cms.menus.items.store') }}">
                    @csrf @if($editing) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label">Menu *</label>
                        <select name="menu_id" class="form-select" required>
                            @foreach($menus as $menu)
                            <option value="{{ $menu->id }}" {{ (string) old('menu_id', $editing?->menu_id ?? $selectedMenu?->id) === (string) $menu->id ? 'selected' : '' }}>{{ $menu->name }} ({{ $menu->location }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Label *</label>
                        <input name="label" class="form-control" value="{{ old('label', $editing?->label) }}" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL *</label>
                        <input name="url" class="form-control" value="{{ old('url', $editing?->url) }}" maxlength="500" placeholder="/ atau /artikel atau https://..." required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-4">
                            <label class="form-label">Target</label>
                            <select name="target" class="form-select">
                                <option value="_self" {{ old('target', $editing?->target ?? '_self') === '_self' ? 'selected' : '' }}>Tab sama</option>
                                <option value="_blank" {{ old('target', $editing?->target) === '_blank' ? 'selected' : '' }}>Tab baru</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label">Urutan</label>
                            <input type="number" name="sort_order" min="0" max="9999" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}">
                        </div>
                        <div class="col-4 d-flex align-items-end">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="menuActive" name="is_active" value="1" {{ old('is_active', $editing?->is_active ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="menuActive">Aktif</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? 'Simpan' : 'Tambah' }}</button>
                    @if($editing)<a href="{{ route('cms.menus', ['location' => $selectedMenu?->location]) }}" class="btn btn-light">Batal</a>@endif
                </form>
                @else
                <p class="text-muted small mb-0">Anda hanya memiliki akses lihat.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
