@extends('app.layout')
@section('title', 'CMS Campaign')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Campaign</li>
        </ol></nav>
        <h1 class="page-title">Campaign Layanan Kesehatan</h1>
        <p class="page-subtitle">Halaman campaign apotek dengan form pendaftaran/lead.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('create-website'))
        <a class="btn btn-primary" href="{{ route('cms.campaigns.create') }}"><i class="bi bi-plus-lg"></i> Buat Campaign</a>
        @endif
    </div>
</div>

@include('app.cms.nav')

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Judul</th><th>Periode</th><th>Status</th><th>Leads</th><th></th></tr></thead>
            <tbody>
                @forelse($rows as $r)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $r->title }}</div>
                        <small class="text-muted">/campaign/{{ $r->slug }}</small>
                    </td>
                    <td class="small text-muted">{{ $r->starts_at?->format('d M Y') ?? '-' }} – {{ $r->ends_at?->format('d M Y') ?? '-' }}</td>
                    <td>{!! $r->isLive() ? '<span class="badge bg-success">Tayang</span>' : '<span class="badge bg-secondary">Tidak aktif</span>' !!}</td>
                    <td class="table-num">{{ $r->leads_count }}</td>
                    <td class="col-actions text-end text-nowrap">
                        @if($r->isLive())<a class="btn btn-ghost btn-icon btn-sm" href="{{ route('campaigns.show', $r->slug) }}" target="_blank" rel="noopener" title="Lihat publik"><i class="bi bi-box-arrow-up-right"></i></a>@endif
                        @if(auth()->user()->hasPermission('edit-website'))
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.campaigns.edit', $r) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                        @endif
                        @if(auth()->user()->hasPermission('delete-website'))
                        <form method="POST" action="{{ route('cms.campaigns.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus campaign ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada campaign.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())<div class="table-footer">{{ $rows->links() }}</div>@endif
</div>
@endsection
