@extends('app.layout')
@section('title', 'CMS A/B Testing')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">A/B Test</li>
        </ol></nav>
        <h1 class="page-title">A/B Testing Landing</h1>
        <p class="page-subtitle">Uji dua variasi judul hero (varian A/B) dan ukur impresi serta klik CTA.</p>
    </div>
</div>

@include('app.cms.nav')

@if(session('success'))<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>@endif

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Daftar eksperimen</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Eksperimen</th><th>Varian</th><th class="table-num">Impresi A/B</th><th class="table-num">Klik A/B</th><th>CTR</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($rows as $r)
                @php
                    $ia=$r->impressions_a; $ib=$r->impressions_b; $ca=$r->clicks_a; $cb=$r->clicks_b;
                    $ctra = $ia > 0 ? round($ca/$ia*100,1) : 0; $ctrb = $ib > 0 ? round($cb/$ib*100,1) : 0;
                @endphp
                <tr>
                    <td><div class="fw-semibold">{{ $r->name }}</div><small class="text-muted">key: <code>{{ $r->key }}</code> · setting: {{ $r->setting_key }}</small>
                        <div class="small text-muted mt-1">A: {{ \Illuminate\Support\Str::limit($r->variant_a, 50) }}<br>B: {{ \Illuminate\Support\Str::limit($r->variant_b, 50) }}</div>
                    </td>
                    <td class="small">A / B</td>
                    <td class="table-num">{{ number_format($ia) }} / {{ number_format($ib) }}</td>
                    <td class="table-num">{{ number_format($ca) }} / {{ number_format($cb) }}</td>
                    <td class="small">{{ $ctra }}% / {{ $ctrb }}%</td>
                    <td>{!! $r->isActiveNow() ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' !!}</td>
                    <td class="col-actions text-end text-nowrap">
                        @if(auth()->user()->hasPermission('edit-website'))<a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.experiments', ['edit' => $r->id]) }}"><i class="bi bi-pencil"></i></a>@endif
                        @if(auth()->user()->hasPermission('delete-website'))<form method="POST" action="{{ route('cms.experiments.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus eksperimen ini?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-icon btn-sm text-danger"><i class="bi bi-trash"></i></button></form>@endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada eksperimen A/B.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card"><div class="card-header"><h2 class="card-title h6 mb-0">{{ $editing ? 'Ubah eksperimen' : 'Buat eksperimen' }}</h2></div><div class="card-body">
            @if($editing || auth()->user()->hasPermission('create-website'))
            <form method="POST" action="{{ $editing ? route('cms.experiments.update', $editing) : route('cms.experiments.store') }}">
                @csrf @if($editing) @method('PUT') @endif
                <div class="mb-3"><label class="form-label">Nama *</label><input name="name" class="form-control" value="{{ old('name', $editing?->name) }}" maxlength="150" required></div>
                <div class="mb-3"><label class="form-label">Key</label><input name="key" class="form-control" value="{{ old('key', $editing?->key) }}" maxlength="100" placeholder="otomatis dari nama"></div>
                <input type="hidden" name="setting_key" value="hero_title">
                <div class="mb-3"><label class="form-label">Varian A — judul hero *</label><textarea name="variant_a" rows="2" class="form-control" maxlength="500" required>{{ old('variant_a', $editing?->variant_a) }}</textarea></div>
                <div class="mb-3"><label class="form-label">Varian B — judul hero *</label><textarea name="variant_b" rows="2" class="form-control" maxlength="500" required>{{ old('variant_b', $editing?->variant_b) }}</textarea></div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><label class="form-label">Mulai</label><input type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at', optional($editing?->starts_at)->format('Y-m-d\TH:i')) }}"></div>
                    <div class="col-6"><label class="form-label">Selesai</label><input type="datetime-local" name="ends_at" class="form-control" value="{{ old('ends_at', optional($editing?->ends_at)->format('Y-m-d\TH:i')) }}"></div>
                </div>
                <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="expActive" name="is_active" value="1" {{ old('is_active', $editing?->is_active ?? true) ? 'checked' : '' }}><label class="form-check-label" for="expActive">Aktif</label></div>
                @if($editing)<div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="expReset" name="reset_stats" value="1"><label class="form-check-label" for="expReset">Reset statistik (impresi & klik)</label></div>@endif
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> {{ $editing ? 'Simpan' : 'Buat' }}</button>
                @if($editing)<a href="{{ route('cms.experiments') }}" class="btn btn-light">Batal</a>@endif
            </form>
            @else<p class="small text-muted mb-0">Anda hanya memiliki akses lihat.</p>@endif
        </div></div>
    </div>
</div>
@endsection
