@extends('app.layout')
@section('title','Ubah Pelanggan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/customers-list">Pelanggan</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $customer->name }}</li>
        </ol></nav>
        <h1 class="page-title">Ubah pelanggan</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('tillora.store.customer.update', $customer) }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama *</label>
                    <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $customer->name) }}" maxlength="255" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Telepon</label>
                    <input name="phone" class="form-control" value="{{ old('phone', $customer->phone) }}" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $customer->email) }}" maxlength="255">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Grup pelanggan</label>
                    <select name="customer_group_id" class="form-select">
                        <option value="">— Tanpa grup —</option>
                        @foreach($groups as $g)
                        <option value="{{ $g->id }}" {{ (string) old('customer_group_id', $customer->customer_group_id ?? '') === (string) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kode pasien</label>
                    <input class="form-control" value="{{ $customer->patient_code ?: '-' }}" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal lahir</label>
                    <input type="date" name="birth_date" class="form-control" value="{{ old('birth_date', optional($customer->birth_date)->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jenis kelamin</label>
                    <select name="gender" class="form-select">
                        <option value="">—</option>
                        <option value="L" @selected(old('gender', $customer->gender) === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('gender', $customer->gender) === 'P')>Perempuan</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Alamat</label>
                    <textarea name="address" rows="2" class="form-control">{{ old('address', $customer->address) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Riwayat alergi obat</label>
                    <textarea name="allergies" rows="2" class="form-control" maxlength="1000">{{ old('allergies', $customer->allergies) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Catatan pasien</label>
                    <textarea name="notes" rows="2" class="form-control" maxlength="2000">{{ old('notes', $customer->notes) }}</textarea>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="cuActive" name="active" value="1" {{ old('active', $customer->active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="cuActive">Aktif</label>
                    </div>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
                <a href="/app/customer-details?id={{ $customer->id }}" class="btn btn-light">Batal</a>
            </div>
        </form>
        <hr>
        <form method="POST" action="{{ route('tillora.store.customer.destroy', $customer) }}" onsubmit="return confirm('Hapus pelanggan ini? Batalkan bila ia punya riwayat transaksi.')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Hapus pelanggan</button>
            <span class="form-text ms-2">Ditolak bila masih punya transaksi.</span>
        </form>
    </div>
</div>
@endsection
