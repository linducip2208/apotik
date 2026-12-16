@extends('app.layout')
@section('title', $campaign->exists ? 'Ubah Campaign' : 'Buat Campaign')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.campaigns') }}">Campaign</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $campaign->exists ? 'Ubah' : 'Buat' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $campaign->exists ? 'Ubah Campaign' : 'Buat Campaign' }}</h1>
    </div>
</div>

@include('app.cms.nav')

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div class="small"><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $campaign->exists ? route('cms.campaigns.update', $campaign) : route('cms.campaigns.store') }}">
    @csrf @if($campaign->exists) @method('PUT') @endif
    <div class="row g-app">
        <div class="col-xl-8">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Judul campaign *</label>
                        <input name="title" class="form-control" value="{{ old('title', $campaign->title) }}" maxlength="200" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug URL</label>
                        <input name="slug" class="form-control" value="{{ old('slug', $campaign->slug) }}" maxlength="220" placeholder="otomatis dari judul bila kosong">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subjudul</label>
                        <input name="subtitle" class="form-control" value="{{ old('subtitle', $campaign->subtitle) }}" maxlength="500">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konten campaign (HTML)</label>
                        <textarea name="content" rows="14" class="form-control font-monospace">{{ old('content', $campaign->content) }}</textarea>
                        <div class="form-text">Contoh: jadwal, syarat, lokasi layanan, atau informasi program kesehatan.</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title h6 mb-0">Publikasi</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Gambar (upload)</label>
                        <input type="file" name="image_file" accept="image/*" class="form-control">
                        <input type="hidden" name="image" value="{{ old('image', $campaign->image) }}">
                        @if($campaign->image)<div class="mt-2"><img src="{{ $campaign->image }}" alt="" style="height:70px;object-fit:cover" class="rounded"></div>@endif
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Mulai</label>
                            <input type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at', optional($campaign->starts_at)->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Selesai</label>
                            <input type="datetime-local" name="ends_at" class="form-control" value="{{ old('ends_at', optional($campaign->ends_at)->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Label CTA</label>
                        <input name="cta_label" class="form-control" value="{{ old('cta_label', $campaign->cta_label) }}" maxlength="120">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL CTA</label>
                        <input name="cta_url" class="form-control" value="{{ old('cta_url', $campaign->cta_url) }}" maxlength="500" placeholder="https://wa.me/... atau #form">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="campActive" name="is_active" value="1" {{ old('is_active', $campaign->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="campActive">Aktif / tayang</label>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 mb-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $campaign->exists ? 'Simpan' : 'Buat' }}</button>
                <a href="{{ route('cms.campaigns') }}" class="btn btn-light">Batal</a>
            </div>
        </div>
    </div>
</form>
@endsection
