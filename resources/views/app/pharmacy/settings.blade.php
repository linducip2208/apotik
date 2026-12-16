@extends('app.layout')
@section('title','Pengaturan Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Pengaturan</li></ol>
        <h1 class="page-title">Pengaturan Farmasi</h1>
        <p class="page-subtitle">Ambang peringatan kedaluwarsa dan masa berlaku resep.</p>
    </div>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="card" style="max-width:720px">
    <div class="card-header"><h2 class="card-title h6 mb-0">Konfigurasi Farmasi</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ route('pharmacy.settings.update') }}">@csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label">Ambang peringatan kedaluwarsa (hari) *</label>
                <input name="thresholds" class="form-control" value="{{ old('thresholds', implode(',', $thresholds)) }}" placeholder="180,90,60,30,7" required>
                <div class="form-text">Pisahkan dengan koma. Contoh default: 180,90,60,30,7. Nilai 1–3650 hari.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Masa berlaku resep (hari) *</label>
                <input type="number" name="validity_days" min="0" max="365" class="form-control" value="{{ old('validity_days', $validityDays) }}" required>
                <div class="form-text">0 = tidak membatasi masa berlaku resep. Jika &gt; 0, resep yang lebih tua dari nilai ini ditolak saat penyerahan.</div>
            </div>
            <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan pengaturan</button>
        </form>
    </div>
</div>
@endsection
