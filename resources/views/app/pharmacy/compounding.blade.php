@extends('app.layout')
@section('title','Racikan')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Racikan</li></ol>
        <h1 class="page-title">Racikan (Compounding)</h1>
        <p class="page-subtitle">Puyer, kapsul, salep, krim — terhubung resep terverifikasi, konsumsi bahan FEFO sekali saja.</p>
    </div>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

@if(auth()->user()->hasPermission('create-farmasi'))
<div class="card mb-4">
    <div class="card-header"><h2 class="card-title h6 mb-0">Buat racikan</h2></div>
    <div class="card-body">
        <form method="POST" action="/app/pharmacy/compounding" class="row g-3" id="cmpForm">@csrf
            <div class="col-md-2"><label class="form-label">Outlet *</label><select name="outlet_id" class="form-select" required>@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Resep terverifikasi *</label><select name="prescription_id" class="form-select" required><option value="">Pilih resep...</option>@foreach($prescriptions as $p)<option value="{{ $p->id }}">{{ $p->prescription_number }} — {{ $p->patient_name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Jenis *</label><select name="preparation_type" class="form-select" required>@foreach(\App\Services\Pharmacy\CompoundingService::TYPES as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Nama racikan *</label><input name="name" class="form-control" required maxlength="255"></div>
            <div class="col-md-2"><label class="form-label">Jumlah</label><input type="number" name="quantity" step="0.001" min="0.001" value="1" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Label satuan</label><input name="unit_label" class="form-control" placeholder="bungkus / botol"></div>
            <div class="col-md-2"><label class="form-label">Biaya kemasan</label><input type="number" name="packaging_cost" step="0.01" min="0" value="0" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Jasa racik</label><input type="number" name="service_fee" step="0.01" min="0" value="0" class="form-control"></div>
            <div class="col-12"><h3 class="h6 mb-0">Bahan</h3></div>
            <div id="cmpItems" class="col-12 row g-2">
                <div class="col-md-5"><select name="ingredients[0][product_id]" class="form-select" required><option value="">Pilih bahan...</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><select name="ingredients[0][unit_id]" class="form-select"><option value="">Satuan dasar</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><input type="number" name="ingredients[0][quantity]" step="0.001" min="0.001" class="form-control" placeholder="Jumlah" required></div>
            </div>
            <div class="col-12"><button type="button" class="btn btn-light btn-sm" id="addCmpItem">+ Tambah bahan</button> <button class="btn btn-primary btn-sm"><i class="bi bi-save"></i> Simpan racikan (draft)</button></div>
        </form>
    </div>
</div>
@endif

<div class="card table-card">
    <div class="card-header"><h2 class="card-title h6 mb-0">Daftar racikan</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No. Racikan</th><th>Nama</th><th>Resep</th><th>Bahan</th><th class="table-num">Total Biaya</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($preparations as $prep)
                <tr>
                    <td><strong>{{ $prep->preparation_number }}</strong><span class="cell-sub d-block text-muted small">{{ $prep->outlet?->name }}</span></td>
                    <td>{{ $prep->name }}<span class="cell-sub d-block text-muted small">{{ $prep->preparation_type }} · {{ rtrim(rtrim(number_format((float)$prep->quantity,3,',','.'),'0'),',') }} {{ $prep->unit_label }}</span></td>
                    <td>{{ $prep->prescription?->prescription_number }}<span class="cell-sub d-block text-muted small">{{ $prep->prescription?->patient_name }}</span></td>
                    <td>@foreach($prep->ingredients as $i)<div class="small">{{ $i->product?->name }} — {{ rtrim(rtrim(number_format((float)$i->quantity,3,',','.'),'0'),',') }}</div>@endforeach</td>
                    <td class="table-num">Rp {{ number_format((float)$prep->total_cost,0,',','.') }}</td>
                    <td><span class="badge bg-{{ $prep->status==='dispensed' ? 'success' : ($prep->status==='verified' ? 'info' : 'warning') }}">{{ $prep->status }}</span></td>
                    <td>
                        @if($prep->status==='draft' && auth()->user()->hasPermission('verify-compounding'))
                            <form method="POST" action="/app/pharmacy/compounding/{{ $prep->id }}/verify" class="d-inline">@csrf<button class="btn btn-success btn-sm">Verifikasi</button></form>
                        @elseif($prep->status==='verified' && auth()->user()->hasPermission('dispense-compounding'))
                            <form method="POST" action="/app/pharmacy/compounding/{{ $prep->id }}/dispense" class="d-inline" onsubmit="return confirm('Serahkan racikan dan konsumsi stok bahan?')">@csrf<button class="btn btn-primary btn-sm">Serahkan</button></form>
                        @else
                            <span class="text-muted small">{{ $prep->verifier?->name ? 'oleh '.$prep->verifier->name : '-' }}</span>
                        @endif
                        @if($prep->status !== 'draft')
                            <a href="{{ route('pharmacy.compounding.label', $prep) }}" target="_blank" class="btn btn-light btn-sm ms-1"><i class="bi bi-printer"></i> Label</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada racikan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $preparations->links() }}</div>
</div>
@push('scripts')
<script>
(function(){
  var i = 1, btn = document.getElementById('addCmpItem');
  if (!btn) return;
  btn.addEventListener('click', function(){
    var box = document.getElementById('cmpItems');
    var wrapper = document.createElement('div'); wrapper.className = 'col-12 row g-2';
    Array.prototype.forEach.call(box.firstElementChild.children, function(el){
      var clone = el.cloneNode(true);
      if (clone.name) clone.name = clone.name.replace('[0]', '['+i+']');
      if (clone.tagName === 'SELECT') clone.selectedIndex = 0; else clone.value = '';
      wrapper.appendChild(clone);
    });
    box.appendChild(wrapper); i++;
  });
})();
</script>
@endpush
@endsection
