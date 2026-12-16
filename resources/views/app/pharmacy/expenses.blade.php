@extends('app.layout')
@section('title', 'Pengeluaran Apotek')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li>
            <li class="breadcrumb-item active">Pengeluaran</li>
        </ol></nav>
        <h1 class="page-title">Pengeluaran Operasional</h1>
        <p class="page-subtitle">Catat biaya listrik, gaji, sewa, ATK, dan operasional apotek. Jurnal dibuat otomatis.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex gap-2"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId == $o->id)>{{ $o->name }}</option>@endforeach</select></form>
    </div>
</div>

@if(session('success'))<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>@endif

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header d-flex justify-content-between align-items-center"><h2 class="card-title h6 mb-0">Daftar pengeluaran</h2><span class="badge bg-primary">Bulan ini: Rp {{ number_format($monthTotal, 0, ',', '.') }}</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th class="table-num">Nominal</th><th></th></tr></thead>
                    <tbody>
                        @forelse($expenses as $exp)
                        <tr>
                            <td class="small">{{ $exp->expense_date?->format('d M Y') }}</td>
                            <td><span class="badge bg-secondary">{{ $exp->category }}</span></td>
                            <td class="small">{{ $exp->description ?: '-' }}<span class="d-block text-muted">{{ $exp->reference_number }}</span></td>
                            <td class="table-num">Rp {{ number_format((float)$exp->amount, 0, ',', '.') }}</td>
                            <td class="text-end">@if(auth()->user()->hasPermission('delete-finance'))<form method="POST" action="{{ route('pharmacy.expenses.destroy', $exp) }}" onsubmit="return confirm('Hapus pengeluaran ini?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-icon btn-sm text-danger"><i class="bi bi-trash"></i></button></form>@endif</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengeluaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($expenses->hasPages())<div class="table-footer">{{ $expenses->links() }}</div>@endif
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Catat pengeluaran</h2></div>
            <div class="card-body">
                @if(auth()->user()->hasPermission('create-finance'))
                <form method="POST" action="{{ route('pharmacy.expenses.store') }}">
                    @csrf
                    <input type="hidden" name="outlet_id" value="{{ $outletId }}">
                    <div class="row g-3">
                        <div class="col-6"><label class="form-label">Kategori *</label><input name="category" class="form-control" value="{{ old('category', 'operasional') }}" maxlength="100" required></div>
                        <div class="col-6"><label class="form-label">Tanggal *</label><input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', now()->toDateString()) }}" required></div>
                        <div class="col-6"><label class="form-label">Nominal (Rp) *</label><input type="number" name="amount" min="1" step="1" class="form-control" value="{{ old('amount') }}" required></div>
                        <div class="col-6"><label class="form-label">No referensi</label><input name="reference_number" class="form-control" value="{{ old('reference_number') }}" maxlength="100"></div>
                        <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="2" class="form-control">{{ old('description') }}</textarea></div>
                    </div>
                    <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-check-lg"></i> Simpan Pengeluaran</button>
                </form>
                @else
                <p class="small text-muted mb-0">Anda hanya memiliki akses lihat.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
