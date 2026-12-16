@extends('app.layout')
@section('title', 'CMS Landing Page')

@section('content')
@php($val = fn (string $key) => old($key, $settings[$key] ?? ''))
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Landing Page</li>
        </ol></nav>
        <h1 class="page-title">Konten Landing Page</h1>
        <p class="page-subtitle">Semua teks hero, judul bagian, CTA, kontak, dan footer yang tampil di halaman publik apotek.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="{{ url('/') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Lihat Landing</a>
    </div>
</div>

@include('app.cms.nav')

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<form method="POST" action="{{ route('cms.landing.update') }}">
    @csrf @method('PUT')

    <div class="card mb-4">
        <div class="card-header"><h2 class="card-title h6 mb-0">Identitas &amp; SEO</h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama situs *</label>
                    <input name="site_name" class="form-control @error('site_name') is-invalid @enderror" value="{{ $val('site_name') }}" maxlength="255" required>
                    @error('site_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tagline singkat</label>
                    <input name="site_tagline" class="form-control @error('site_tagline') is-invalid @enderror" value="{{ $val('site_tagline') }}" maxlength="255">
                    @error('site_tagline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Meta title SEO</label>
                    <input name="meta_title" class="form-control @error('meta_title') is-invalid @enderror" value="{{ $val('meta_title') }}" maxlength="200">
                    @error('meta_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Meta description SEO</label>
                    <textarea name="meta_description" rows="2" maxlength="500" class="form-control @error('meta_description') is-invalid @enderror">{{ $val('meta_description') }}</textarea>
                    @error('meta_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h2 class="card-title h6 mb-0">Hero</h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Badge hero</label>
                    <input name="hero_badge" class="form-control" value="{{ $val('hero_badge') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul hero *</label>
                    <input name="hero_title" class="form-control @error('hero_title') is-invalid @enderror" value="{{ $val('hero_title') }}" maxlength="255" required>
                    @error('hero_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Subjudul hero</label>
                    <textarea name="hero_subtitle" rows="2" maxlength="500" class="form-control @error('hero_subtitle') is-invalid @enderror">{{ $val('hero_subtitle') }}</textarea>
                    @error('hero_subtitle')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Label tombol utama</label>
                    <input name="hero_primary_label" class="form-control" value="{{ $val('hero_primary_label') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL tombol utama</label>
                    <input name="hero_primary_url" class="form-control" value="{{ $val('hero_primary_url') }}" maxlength="255">
                    <div class="form-text">URL relatif seperti /login atau /app/pharmacy.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Label tombol sekunder</label>
                    <input name="hero_secondary_label" class="form-control" value="{{ $val('hero_secondary_label') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL tombol sekunder</label>
                    <input name="hero_secondary_url" class="form-control" value="{{ $val('hero_secondary_url') }}" maxlength="255">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h2 class="card-title h6 mb-0">Judul bagian halaman</h2>
            <div class="d-flex gap-2">
                <a class="btn btn-light btn-sm" href="{{ route('cms.features') }}">Fitur</a>
                <a class="btn btn-light btn-sm" href="{{ route('cms.testimonials') }}">Testimoni</a>
                <a class="btn btn-light btn-sm" href="{{ route('cms.faqs') }}">FAQ</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Judul fitur</label>
                    <input name="features_title" class="form-control" value="{{ $val('features_title') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Subjudul fitur</label>
                    <input name="features_subtitle" class="form-control" value="{{ $val('features_subtitle') }}" maxlength="500">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul alur kerja</label>
                    <input name="workflow_title" class="form-control" value="{{ $val('workflow_title') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Subjudul alur kerja</label>
                    <input name="workflow_subtitle" class="form-control" value="{{ $val('workflow_subtitle') }}" maxlength="500">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul testimoni</label>
                    <input name="testimonials_title" class="form-control" value="{{ $val('testimonials_title') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Subjudul testimoni</label>
                    <input name="testimonials_subtitle" class="form-control" value="{{ $val('testimonials_subtitle') }}" maxlength="500">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul artikel</label>
                    <input name="articles_title" class="form-control" value="{{ $val('articles_title') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Subjudul artikel</label>
                    <input name="articles_subtitle" class="form-control" value="{{ $val('articles_subtitle') }}" maxlength="500">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul FAQ</label>
                    <input name="faq_title" class="form-control" value="{{ $val('faq_title') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Subjudul FAQ</label>
                    <input name="faq_subtitle" class="form-control" value="{{ $val('faq_subtitle') }}" maxlength="500">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h2 class="card-title h6 mb-0">Call to Action</h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Judul CTA</label>
                    <input name="cta_title" class="form-control" value="{{ $val('cta_title') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Subjudul CTA</label>
                    <input name="cta_subtitle" class="form-control" value="{{ $val('cta_subtitle') }}" maxlength="500">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Label tombol CTA</label>
                    <input name="cta_primary_label" class="form-control" value="{{ $val('cta_primary_label') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL tombol CTA</label>
                    <input name="cta_primary_url" class="form-control" value="{{ $val('cta_primary_url') }}" maxlength="255">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h2 class="card-title h6 mb-0">Footer &amp; Kontak</h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Deskripsi footer</label>
                    <textarea name="footer_description" rows="2" maxlength="500" class="form-control">{{ $val('footer_description') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email kontak</label>
                    <input type="email" name="contact_email" class="form-control @error('contact_email') is-invalid @enderror" value="{{ $val('contact_email') }}" maxlength="200">
                    @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Telepon</label>
                    <input name="contact_phone" class="form-control" value="{{ $val('contact_phone') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nomor WhatsApp</label>
                    <input name="contact_whatsapp" class="form-control" value="{{ $val('contact_whatsapp') }}" maxlength="255" placeholder="62812...">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alamat</label>
                    <input name="contact_address" class="form-control" value="{{ $val('contact_address') }}" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL Instagram</label>
                    <input name="social_instagram" class="form-control" value="{{ $val('social_instagram') }}" maxlength="255" placeholder="https://instagram.com/...">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL Facebook</label>
                    <input name="social_facebook" class="form-control" value="{{ $val('social_facebook') }}" maxlength="255" placeholder="https://facebook.com/...">
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan Konten Landing</button>
        <a href="{{ route('cms.dashboard') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection
