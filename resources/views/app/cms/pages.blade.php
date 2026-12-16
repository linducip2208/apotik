@extends('app.layout')
@section('title', 'CMS Halaman')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Halaman</li>
        </ol></nav>
        <h1 class="page-title">Halaman Statis</h1>
        <p class="page-subtitle">Halaman seperti Tentang Kami dan Kebijakan Privasi yang tertaut dari footer landing page.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('create-website'))
        <a class="btn btn-primary" href="{{ route('cms.pages.create') }}"><i class="bi bi-plus-lg"></i> Buat Halaman</a>
        @endif
    </div>
</div>

@include('app.cms.nav')

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card table-card">
    <div class="table-toolbar">
        <form method="GET" action="{{ route('cms.pages') }}" class="d-flex gap-2">
            <input name="q" class="form-control" style="max-width:280px" placeholder="Cari judul halaman..." value="{{ request('q') }}">
            <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Judul</th><th>Status</th><th>Tanggal terbit</th><th>Diperbarui</th><th></th></tr></thead>
            <tbody>
                @forelse($rows as $r)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $r->title }}</div>
                        <small class="text-muted">/halaman/{{ $r->slug }}</small>
                    </td>
                    <td>
                        @if($r->status === 'published')
                            <span class="badge bg-success">Terbit</span>
                        @elseif($r->status === 'review')
                            <span class="badge bg-warning text-dark">Review</span>
                        @elseif($r->status === 'archived')
                            <span class="badge bg-dark">Arsip</span>
                        @else
                            <span class="badge bg-secondary">Draft</span>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $r->published_at?->format('d M Y H:i') ?? '-' }}</td>
                    <td class="small text-muted">{{ $r->updated_at?->format('d M Y H:i') }}</td>
                    <td class="col-actions text-end text-nowrap">
                        @if($r->isVisible())
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('pages.show', $r->slug) }}" target="_blank" rel="noopener" title="Lihat publik"><i class="bi bi-box-arrow-up-right"></i></a>
                        @endif
                        @if(auth()->user()->hasPermission('edit-website'))
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('cms.pages.edit', $r->slug) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                        @endif
                        @if(auth()->user()->hasPermission('delete-website'))
                        <form method="POST" action="{{ route('cms.pages.destroy', $r->slug) }}" class="d-inline" onsubmit="return confirm('Hapus halaman ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada halaman statis.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())<div class="table-footer">{{ $rows->links() }}</div>@endif
</div>
@endsection
