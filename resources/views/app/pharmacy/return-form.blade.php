@extends('app.layout')
@section('title','Buat Retur Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item"><a href="/app/pharmacy/returns?outlet_id={{ $outletId }}">Retur</a></li><li class="breadcrumb-item active">Baru</li></ol>
        <h1 class="page-title">Buat Retur Penjualan</h1>
        <p class="page-subtitle">Pilih order sumber; batch asal ditampilkan untuk restorasi/karantina yang akurat.</p>
    </div>
</div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li></ul>@endforeach</div>@endif

<div class="card"><div class="card-body">
    <form method="GET" action="{{ route('pharmacy.returns.create') }}" class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label">Outlet</label><select name="outlet_id" class="form-select">@foreach(auth()->user()->accessibleOutlets()->get(['id','name']) as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Order sumber</label><select name="order_id" class="form-select" onchange="this.form.submit()">
            <option value="">— Pilih order —</option>
            @foreach($orders as $o)<option value="{{ $o->id }}" @selected((int)request('order_id') === $o->id)>{{ $o->order_number }} ({{ $o->created_at?->format('Y-m-d') }})</option>@endforeach
        </select></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-light w-100">Muat order</button></div>
    </form>

    @if($order)
    <form method="POST" action="{{ route('pharmacy.returns.store') }}" onsubmit="return confirm('Simpan retur pending?')">
        @csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th style="width:44px;"></th><th>Produk</th><th>Batch asal</th><th class="table-num">Kuantitas</th><th class="table-num">Qty retur</th><th>Disposisi</th></tr></thead>
                <tbody>
                @foreach($allocations as $idx => $a)
                    <tr>
                        <td><input type="checkbox" class="form-check-input ret-check" checked></td>
                        <td>{{ $a['product_name'] }}
                            <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $a['product_id'] }}">
                            <input type="hidden" name="items[{{ $idx }}][unit_price]" value="{{ $a['unit_price'] }}">
                            @if($a['batch_id'])<input type="hidden" name="items[{{ $idx }}][batch_id]" value="{{ $a['batch_id'] }}">@endif
                        </td>
                        <td>@if($a['batch_id'])<span class="badge bg-light text-dark">{{ $a['batch_number'] }}</span><span class="d-block small text-muted">exp {{ $a['expiry_date'] }}</span>@else<span class="text-muted small">Non-batch</span>@endif</td>
                        <td class="table-num">{{ rtrim(rtrim(number_format((float)$a['quantity'],3,',','.'),'0'),',') }}</td>
                        <td style="width:130px;"><input type="number" name="items[{{ $idx }}][quantity]" min="0" max="{{ (int)floor($a['quantity']) }}" step="1" value="0" class="form-control form-control-sm text-end ret-qty"></td>
                        <td style="width:170px;"><select name="items[{{ $idx }}][disposition]" class="form-select form-select-sm">
                            <option value="sellable">Sellable (kembali ke batch)</option>
                            <option value="quarantine">Karantina</option>
                            <option value="damaged">Rusak</option>
                            <option value="destroyed">Dimusnahkan</option>
                        </select></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div id="retHiddenQty" class="d-none"></div>
        <div class="row g-3 mt-1">
            <div class="col-md-6"><label class="form-label">Alasan *</label><input name="reason" class="form-control" required maxlength="1000" value="{{ old('reason') }}"></div>
            <div class="col-md-6"><label class="form-label">Catatan</label><input name="notes" class="form-control" maxlength="1000" value="{{ old('notes') }}"></div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan retur (pending)</button>
            <a href="/app/pharmacy/returns?outlet_id={{ $outletId }}" class="btn btn-light">Batal</a>
        </div>
    </form>
    @else
        <p class="text-muted mb-0">Pilih order sumber untuk memuat produk dan batch asal penjualan.</p>
    @endif
</div></div>
@endsection
@push('scripts')
<script>
(function(){
  var form = document.querySelector('form[action$="/returns"]');
  if (!form || !form.querySelector('.ret-check')) return;
  form.addEventListener('submit', function(){
    form.querySelectorAll('tbody tr').forEach(function(tr){
      var c = tr.querySelector('.ret-check'), q = tr.querySelector('.ret-qty');
      if (!c || !q) return;
      if (!c.checked || parseInt(q.value || 0) <= 0) {
        q.disabled = true;
        tr.querySelectorAll('input:not(.ret-check), select').forEach(function(el){ el.disabled = true; });
      }
    });
  });
})();
</script>
@endpush
