@extends('app.layout')
@section('title', 'Akun Perkiraan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy/finance">Keuangan</a></li><li class="breadcrumb-item active">Akun Perkiraan</li></ol></nav>
        <h1 class="page-title">Chart of Accounts</h1>
        <p class="page-subtitle">Daftar akun perkiraan yang dipakai jurnal otomatis apotek.</p>
    </div>
    <div class="page-actions"><a class="btn btn-light" href="{{ route('pharmacy.journals') }}"><i class="bi bi-journal-text"></i> Jurnal Umum</a></div>
</div>
<div class="card table-card">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Kode</th><th>Nama Akun</th><th>Tipe</th><th>Saldo Normal</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($accounts as $a)
            <tr><td class="font-monospace">{{ $a->code }}</td><td class="fw-semibold">{{ $a->name }}</td><td class="small text-muted">{{ $a->type }}</td><td class="small">{{ $a->normal_balance }}</td><td>{!! $a->active ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' !!}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada akun perkiraan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
