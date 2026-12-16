@extends('app.layout')
@section('title','Pembelian Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Pembelian</li></ol>
        <h1 class="page-title">Pembelian & Penerimaan Batch</h1>
        <p class="page-subtitle">Terima PO parsial/penuh dengan registrasi batch dan kedaluwarsa.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex gap-2"><select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></form>
        <a class="btn btn-light" href="/app/purchase-orders"><i class="bi bi-clipboard-check"></i> Daftar PO Retail</a>
    </div>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

@if($po)
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title h6 mb-0">Terima PO {{ $po->po_number }} — {{ $po->supplier?->name }}</h2>
        <a href="/app/pharmacy/purchases?outlet_id={{ $outletId }}" class="btn btn-light btn-sm">Tutup</a>
    </div>
    <div class="card-body">
        @if($po->status === 'received')
            <div class="alert alert-info mb-0">PO ini sudah diterima penuh.</div>
        @elseif($po->status === 'cancelled')
            <div class="alert alert-warning mb-0">PO dibatalkan.</div>
        @elseif($po->status !== 'ordered' && $po->status !== 'partially_received')
            <div class="alert alert-warning mb-0">PO harus berstatus ordered untuk diterima (status sekarang: {{ $po->status }}).</div>
        @else
        <form method="POST" action="{{ route('pharmacy.purchases.receive') }}">
            @csrf
            <input type="hidden" name="outlet_id" value="{{ $outletId }}">
            <input type="hidden" name="purchase_order_id" value="{{ $po->id }}">
            <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Produk</th><th class="table-num">Dipesan</th><th class="table-num">Diterima</th><th class="table-num">Sisa</th><th style="width:110px;">Qty terima</th><th style="width:140px;">No. Batch</th><th style="width:150px;">Expiry</th><th style="width:130px;">Harga pokok</th></tr></thead>
                    <tbody>
                    @foreach($poItems as $idx => $row)
                        <tr>
                            <td>{{ $row['item']->product?->name }}<input type="hidden" name="items[{{ $idx }}][purchase_order_item_id]" value="{{ $row['item']->id }}"></td>
                            <td class="table-num">{{ rtrim(rtrim(number_format((float)$row['item']->quantity,3,',','.'),'0'),',') }}</td>
                            <td class="table-num">{{ rtrim(rtrim(number_format((float)$row['received'],3,',','.'),'0'),',') }}</td>
                            <td class="table-num">{{ rtrim(rtrim(number_format((float)$row['remaining'],3,',','.'),'0'),',') }}</td>
                            <td><input type="number" name="items[{{ $idx }}][quantity]" class="form-control form-control-sm" min="0" max="{{ $row['remaining'] }}" step="0.001" value="{{ $row['remaining'] > 0 ? $row['remaining'] : 0 }}"></td>
                            <td><input name="items[{{ $idx }}][batch_number]" class="form-control form-control-sm" maxlength="120" @disabled($row['remaining'] <= 0)></td>
                            <td><input type="date" name="items[{{ $idx }}][expiry_date]" class="form-control form-control-sm" min="{{ today()->toDateString() }}" @disabled($row['remaining'] <= 0)></td>
                            <td><input type="number" name="items[{{ $idx }}][unit_cost]" class="form-control form-control-sm" min="0" step="0.01" value="{{ $row['item']->unit_price }}"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <button class="btn btn-primary"><i class="bi bi-box-arrow-in-down"></i> Simpan penerimaan</button>
        </form>
        @endif
    </div>
</div>
@endif

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Purchase Order</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>No. PO</th><th>Supplier</th><th class="table-num">Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td>{{ $o->po_number }}<span class="d-block small text-muted">{{ $o->created_at?->format('Y-m-d') }}</span></td>
                        <td>{{ $o->supplier?->name }}</td>
                        <td class="table-num">Rp {{ number_format((float)$o->total_amount,0,',','.') }}</td>
                        <td><span class="badge bg-{{ $o->status==='received' ? 'success' : ($o->status==='cancelled' ? 'secondary' : 'warning') }}">{{ $o->status }}</span></td>
                        <td class="text-end"><a class="btn btn-light btn-sm" href="/app/pharmacy/purchases?outlet_id={{ $outletId }}&po_id={{ $o->id }}">Terima</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada PO di outlet ini.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card table-card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Penerimaan barang (GRN)</h2></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>No. Receipt</th><th>PO</th><th>Batch</th><th>Tanggal</th></tr></thead>
                <tbody>
                @forelse($receipts as $r)
                    <tr>
                        <td>{{ $r->receipt_number }}</td>
                        <td>{{ $r->purchaseOrder?->po_number }}</td>
                        <td>@foreach($r->items as $i)<span class="badge bg-light text-dark">{{ $i->batch?->batch_number }} ({{ rtrim(rtrim(number_format((float)$i->quantity,3,',','.'),'0'),',') }})</span> @endforeach</td>
                        <td>{{ $r->received_date?->toDateString() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada penerimaan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
