@extends('app.layout')
@section('title', 'Stock Opname '.$opname->opname_number)

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="{{ route('pharmacy.stock-opnames', ['outlet_id' => $opname->outlet_id]) }}">Stock Opname</a></li><li class="breadcrumb-item active">{{ $opname->opname_number }}</li></ol></nav>
        <h1 class="page-title">Stock Opname {{ $opname->opname_number }}</h1>
        <p class="page-subtitle">{{ $opname->outlet->name ?? 'Outlet' }} · Status: <strong>{{ $opname->status }}</strong> · {{ $opname->items->count() }} batch</p>
    </div>
</div>
@if(session('success'))<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>@endif
<form method="POST" action="{{ route('pharmacy.stock-opnames.update', $opname->id) }}">
    @csrf @method('PUT')
    <div class="card table-card">
        <div class="card-header d-flex justify-content-between align-items-center"><h2 class="card-title h6 mb-0">Hitung stok fisik</h2>@if($opname->status === 'draft' && auth()->user()->hasPermission('edit-inventori'))<button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check-lg"></i> Simpan Jumlah Fisik</button>@endif</div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>Obat</th><th>Batch / ED</th><th class="table-num">Sistem</th><th style="width:140px">Fisik</th><th class="table-num">Selisih</th><th>Catatan</th></tr></thead>
            <tbody>
            @foreach($opname->items as $item)
            <tr>
                <td><strong>{{ $item->product?->name ?? 'Produk' }}</strong><span class="d-block small text-muted">{{ $item->product?->sku }}</span></td>
                <td class="small">{{ $item->batch?->batch_number ?? '-' }}<span class="d-block text-muted">ED {{ $item->batch?->expiry_date?->format('d M Y') ?? '-' }}</span></td>
                <td class="table-num">{{ rtrim(rtrim(number_format((float)$item->system_qty, 3, ',', '.'), '0'), ',') }}</td>
                <td><input type="number" step="1" min="0" name="items[{{ $item->id }}][actual_qty]" value="{{ old('items.'.$item->id.'.actual_qty', (float)$item->actual_qty) }}" class="form-control form-control-sm text-end" {{ $opname->status !== 'draft' ? 'readonly' : '' }}></td>
                <td class="table-num">{{ rtrim(rtrim(number_format((float)$item->difference, 3, ',', '.'), '0'), ',') }}</td>
                <td><input name="items[{{ $item->id }}][notes]" value="{{ old('items.'.$item->id.'.notes', $item->notes) }}" class="form-control form-control-sm" {{ $opname->status !== 'draft' ? 'readonly' : '' }}></td>
            </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
</form>
@if($opname->status === 'draft' && auth()->user()->hasPermission('edit-inventori'))
<form method="POST" action="{{ route('pharmacy.stock-opnames.approve', $opname->id) }}" class="mt-3" onsubmit="return confirm('Setujui stock opname dan sesuaikan stok batch?')">
    @csrf
    <button class="btn btn-success" type="submit"><i class="bi bi-check2-circle"></i> Setujui &amp; Sesuaikan Stok</button>
    <a href="{{ route('pharmacy.stock-opnames', ['outlet_id' => $opname->outlet_id]) }}" class="btn btn-light">Kembali</a>
</form>
@endif
@endsection
