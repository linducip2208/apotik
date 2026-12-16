@extends('app.layout')
@section('title', 'CMS Leads & Pesan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('cms.dashboard') }}">CMS Website</a></li>
            <li class="breadcrumb-item active" aria-current="page">Leads</li>
        </ol></nav>
        <h1 class="page-title">Leads &amp; Pesan Kontak</h1>
        <p class="page-subtitle">Pesan dari form kontak landing page dan pendaftaran campaign apotek.</p>
    </div>
</div>

@include('app.cms.nav')

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif

<div class="card table-card">
    <div class="table-toolbar">
        <form method="GET" action="{{ route('cms.leads') }}" class="d-flex flex-wrap gap-2">
            <select name="status" class="form-select" style="max-width:170px" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach(['new' => 'Baru', 'contacted' => 'Sudah dihubungi', 'closed' => 'Selesai'] as $val => $label)
                <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="source" class="form-select" style="max-width:170px" onchange="this.form.submit()">
                <option value="">Semua sumber</option>
                <option value="contact" {{ request('source') === 'contact' ? 'selected' : '' }}>Kontak</option>
                <option value="campaign" {{ request('source') === 'campaign' ? 'selected' : '' }}>Campaign</option>
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Pengirim</th><th>Pesan</th><th>Sumber</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($rows as $r)
                <tr>
                    <td class="small text-muted text-nowrap">{{ $r->created_at?->format('d M Y H:i') }}</td>
                    <td>
                        <div class="fw-semibold">{{ $r->name }}</div>
                        <small class="text-muted">{{ $r->email }} {{ $r->phone ? '· '.$r->phone : '' }}</small>
                    </td>
                    <td style="max-width:340px">
                        @if($r->subject)<div class="fw-semibold small">{{ $r->subject }}</div>@endif
                        <div class="small">{{ $r->message }}</div>
                        <form method="POST" action="{{ route('cms.leads.update', $r) }}" class="d-flex flex-wrap gap-2 mt-2">
                            @csrf @method('PUT')
                            <select name="status" class="form-select form-select-sm" style="max-width:150px">
                                @foreach(['new' => 'Baru', 'contacted' => 'Dihubungi', 'closed' => 'Selesai'] as $val => $label)
                                <option value="{{ $val }}" {{ $r->status === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input name="admin_notes" class="form-control form-control-sm" style="max-width:230px" value="{{ $r->admin_notes }}" placeholder="Catatan internal">
                            @if(auth()->user()->hasPermission('edit-website'))
                            <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-check-lg"></i></button>
                            @endif
                        </form>
                    </td>
                    <td class="small">
                        {{ $r->source === 'campaign' ? 'Campaign' : 'Kontak' }}
                        @if($r->campaign)<div class="text-muted">{{ $r->campaign->title }}</div>@endif
                    </td>
                    <td>
                        @if($r->status === 'new')<span class="badge bg-warning text-dark">Baru</span>
                        @elseif($r->status === 'contacted')<span class="badge bg-info">Dihubungi</span>
                        @else<span class="badge bg-success">Selesai</span>@endif
                    </td>
                    <td class="text-end">
                        @if(auth()->user()->hasPermission('delete-website'))
                        <form method="POST" action="{{ route('cms.leads.destroy', $r) }}" onsubmit="return confirm('Hapus lead ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pesan/lead masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())<div class="table-footer">{{ $rows->links() }}</div>@endif
</div>
@endsection
