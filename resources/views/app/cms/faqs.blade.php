@extends('app.layout')
@section('title', 'CMS FAQ')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">FAQ</li>
        </ol></nav>
        <h1 class="page-title">FAQ Landing Page</h1>
        <p class="page-subtitle">Pertanyaan dan jawaban yang tampil di bagian FAQ landing page.</p>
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
            <div class="card-header"><h2 class="card-title h6 mb-0">Daftar FAQ</h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Urutan</th><th>Pertanyaan</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse($rows as $r)
                        <tr>
                            <td class="table-num">{{ $r->sort_order }}</td>
                            <td>
                                <div class="fw-semibold">{{ $r->question }}</div>
                                <small class="text-muted">{{ \Illuminate\Support\Str::limit($r->answer, 90) }}</small>
                            </td>
                            <td>{!! $r->is_active ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' !!}</td>
                            <td class="col-actions text-end text-nowrap">
                                @if(auth()->user()->hasPermission('edit-website'))
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.faqs', ['edit' => $r->id]) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('delete-website'))
                                <form method="POST" action="{{ route('cms.faqs.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus FAQ ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada FAQ.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">{{ $editing ? 'Ubah FAQ' : 'Tambah FAQ' }}</h2></div>
            <div class="card-body">
                @if($editing || auth()->user()->hasPermission('create-website'))
                <form method="POST" action="{{ $editing ? route('cms.faqs.update', $editing) : route('cms.faqs.store') }}">
                    @csrf @if($editing) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label">Pertanyaan *</label>
                        <input name="question" class="form-control @error('question') is-invalid @enderror" value="{{ old('question', $editing?->question) }}" maxlength="255" required>
                        @error('question')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jawaban *</label>
                        <textarea name="answer" rows="4" maxlength="3000" class="form-control @error('answer') is-invalid @enderror" required>{{ old('answer', $editing?->answer) }}</textarea>
                        @error('answer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Urutan</label>
                            <input type="number" name="sort_order" min="0" max="9999" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}">
                        </div>
                        <div class="col-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="faqActive" name="is_active" value="1" {{ old('is_active', $editing?->is_active ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="faqActive">Aktif</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? 'Simpan' : 'Tambah' }}</button>
                    @if($editing)<a href="{{ route('cms.faqs') }}" class="btn btn-light">Batal</a>@endif
                </form>
                @else
                <p class="text-muted small mb-0">Anda hanya memiliki akses lihat untuk fitur ini.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
