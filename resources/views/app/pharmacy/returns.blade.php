@extends('app.layout')
@section('title','Retur Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Retur</li></ol>
        <h1 class="page-title">Retur Penjualan Farmasi</h1>
        <p class="page-subtitle">Retur berbasis batch; barang rusak/expired masuk karantina, bukan stok jual.</p>
    </div>
    <div class="page-actions">
        <form method="GET"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach(auth()->user()->accessibleOutlets()->get(['id','name']) as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></form>
        <a class="btn btn-primary" href="/app/pharmacy/returns/baru?outlet_id={{ $outletId }}"><i class="bi bi-plus-lg"></i> Buat retur</a>
        </div>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="card table-card">
    <div class="card-header"><h2 class="card-title h6 mb-0">Daftar retur</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No. Retur</th><th>Order</th><th>Item & Batch</th><th class="table-num">Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($returns as $r)
                <tr>
                    <td><strong>{{ $r->return_number }}</strong><span class="d-block small text-muted">{{ $r->created_at?->format('Y-m-d H:i') }} · {{ $r->user?->name }}</span></td>
                    <td>{{ $r->order?->order_number }}<span class="d-block small text-muted">{{ $r->reason }}</span></td>
                    <td>
                        @foreach($r->returnItems as $it)
                            <div class="small">{{ $it->product?->name }} × {{ rtrim(rtrim(number_format((float)$it->quantity,3,',','.'),'0'),',') }} ({{ $it->disposition }})
                                @foreach($it->batches as $b)<span class="badge bg-light text-dark">batch {{ $b->batch?->batch_number }}</span>@endforeach
                            </div>
                        @endforeach
                    </td>
                    <td class="table-num">Rp {{ number_format((float)$r->total_amount,0,',','.') }}</td>
                    <td><span class="badge bg-{{ $r->status==='completed' ? 'success' : ($r->status==='pending' ? 'warning' : 'secondary') }}">{{ $r->status }}</span></td>
                    <td>
                        @if($r->status === 'pending' && auth()->user()->hasPermission('create-farmasi'))
                            <form method="POST" action="{{ route('pharmacy.returns.complete', $r) }}" onsubmit="return confirm('Selesaikan retur dan perbarui stok/karantina batch?')">@csrf
                                <button class="btn btn-primary btn-sm">Selesaikan</button>
                            </form>
                        @else
                            <span class="text-muted small">{{ $r->completed_at?->format('Y-m-d H:i') ?? '-' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada retur farmasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $returns->links() }}</div>
</div>
@endsection
