@extends('app.layout')
@section('title', 'Jurnal Umum')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy/finance">Keuangan</a></li><li class="breadcrumb-item active">Jurnal Umum</li></ol></nav>
        <h1 class="page-title">Jurnal Umum</h1>
        <p class="page-subtitle">Jurnal otomatis dari penjualan, HPP batch, pembelian, retur, dan pengeluaran.</p>
    </div>
    <div class="page-actions"><a class="btn btn-light" href="{{ route('pharmacy.accounts') }}"><i class="bi bi-list-ul"></i> Akun Perkiraan</a></div>
</div>
<div class="card table-card">
    <div class="table-toolbar"><form method="GET" class="d-flex gap-2"><input name="q" class="form-control" placeholder="Cari nomor / deskripsi..." value="{{ request('q') }}"><button class="btn btn-light"><i class="bi bi-search"></i></button></form></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>No Jurnal</th><th>Tanggal</th><th>Deskripsi</th><th>Status</th><th class="table-num">Total Debit</th><th class="table-num">Total Kredit</th></tr></thead>
        <tbody>
        @forelse($journals as $j)
        <tr>
            <td class="font-monospace">{{ $j->journal_number }}</td>
            <td class="small">{{ $j->journal_date?->format('d M Y') }}</td>
            <td>{{ $j->description }}<span class="d-block small text-muted">{{ $j->reference_type }} #{{ $j->reference_id }}</span></td>
            <td><span class="badge bg-{{ $j->status === 'posted' ? 'success' : 'secondary' }}">{{ $j->status }}</span></td>
            <td class="table-num">Rp {{ number_format((float)$j->items->sum('debit'), 0, ',', '.') }}</td>
            <td class="table-num">Rp {{ number_format((float)$j->items->sum('credit'), 0, ',', '.') }}</td>
        </tr>
        @empty
        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada jurnal.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($journals->hasPages())<div class="table-footer">{{ $journals->links() }}</div>@endif
</div>
@endsection
