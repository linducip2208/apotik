@extends('app.layout')
@section('title','Resep')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">Resep</li></ol>
        <h1 class="page-title">Manajemen Resep</h1>
        <p class="page-subtitle">Pencatatan resep, verifikasi apoteker, dan penyerahan obat parsial/penuh via POS/API.</p>
    </div>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

@if(auth()->user()->hasPermission('create-farmasi'))
<div class="card mb-4">
    <div class="card-header"><h2 class="card-title h6 mb-0">Buat resep baru</h2></div>
    <div class="card-body">
        <form method="POST" action="/app/pharmacy/prescriptions" class="row g-3" id="rxForm">@csrf
            <div class="col-md-3"><label class="form-label">Outlet *</label><select name="outlet_id" class="form-select" required>@foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Nama pasien *</label><input name="patient_name" class="form-control" required maxlength="255"></div>
            <div class="col-md-2"><label class="form-label">Umur</label><input type="number" name="patient_age" min="0" max="150" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">JK</label><select name="patient_gender" class="form-select"><option value="">-</option><option value="L">L</option><option value="P">P</option></select></div>
            <div class="col-md-2"><label class="form-label">Tanggal resep</label><input type="date" name="prescribed_date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}"></div>
            <div class="col-md-4"><label class="form-label">Dokter penulis *</label><input name="practitioner_name" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">No. SIP/STR</label><input name="practitioner_license_number" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Catatan</label><input name="notes" class="form-control"></div>
            <div class="col-12"><hr class="my-1"><h3 class="h6">Item resep</h3></div>
            <div id="rxItems" class="col-12 row g-2">
                <div class="col-md-4"><select name="items[0][product_id]" class="form-select" required><option value="">Pilih obat...</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }} {{ $p->strength }}</option>@endforeach</select></div>
                <div class="col-md-2"><input type="number" name="items[0][quantity_prescribed]" min="1" step="1" class="form-control" placeholder="Jumlah" required></div>
                <div class="col-md-2"><input name="items[0][dosage]" class="form-control" placeholder="Dosis"></div>
                <div class="col-md-2"><input name="items[0][frequency]" class="form-control" placeholder="Frekuensi"></div>
                <div class="col-md-2"><input name="items[0][duration]" class="form-control" placeholder="Durasi"></div>
            </div>
            <div class="col-12"><button type="button" class="btn btn-light btn-sm" id="addRxItem">+ Tambah item</button> <button class="btn btn-primary btn-sm"><i class="bi bi-save"></i> Simpan resep (draft)</button></div>
        </form>
    </div>
</div>
@endif

<div class="card table-card">
    <div class="card-header"><h2 class="card-title h6 mb-0">Daftar resep</h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No. Resep</th><th>Pasien</th><th>Dokter</th><th>Item</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($prescriptions as $rx)
                <tr>
                    <td><strong>{{ $rx->prescription_number }}</strong><span class="cell-sub d-block text-muted small">{{ $rx->prescribed_date?->toDateString() }} · {{ $rx->outlet?->name }}</span></td>
                    <td>{{ $rx->patient_name }}</td>
                    <td>{{ $rx->practitioner_name }}</td>
                    <td>
                        @foreach($rx->items as $item)
                            <div class="small">{{ $item->medicine_name }} — {{ rtrim(rtrim(number_format((float)$item->quantity_dispensed,3,',','.'),'0'),',') }}/{{ rtrim(rtrim(number_format((float)$item->totalAuthorizedQuantity(),3,',','.'),'0'),',') }}@if($item->refill_allowed) <span class="badge bg-light text-dark">refill {{ $item->refill_used }}/{{ $item->refill_count }}</span>@endif</div>
                        @endforeach
                    </td>
                    <td><span class="badge bg-{{ in_array($rx->status,['draft','rejected']) ? 'warning' : ($rx->status==='dispensed' ? 'success' : 'info') }}">{{ $rx->status }}</span></td>
                    <td>
                        @if($rx->status === 'draft' && auth()->user()->hasPermission('verify-prescription'))
                            <form method="POST" action="/app/pharmacy/prescriptions/{{ $rx->id }}/verify" class="d-inline">@csrf<button class="btn btn-success btn-sm">Verifikasi</button></form>
                            <details class="d-inline-block"><summary class="btn btn-light btn-sm">Tolak</summary>
                                <form method="POST" action="/app/pharmacy/prescriptions/{{ $rx->id }}/reject" class="mt-2">@csrf<input name="reason" class="form-control form-control-sm mb-1" placeholder="Alasan penolakan" required><button class="btn btn-danger btn-sm">Tolak resep</button></form>
                            </details>
                        @else
                            <span class="text-muted small">{{ $rx->verifier?->name ? 'oleh '.$rx->verifier->name : '-' }}</span>
                        @endif
                        @if(auth()->user()->hasPermission('create-farmasi') || auth()->user()->hasPermission('edit-farmasi'))
                            <details class="mt-1"><summary class="btn btn-light btn-sm">Dokumen</summary>
                                <form method="POST" action="{{ route('pharmacy.prescriptions.document.store', $rx) }}" enctype="multipart/form-data" class="mt-2">@csrf
                                    <input type="file" name="document" class="form-control form-control-sm mb-1" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <button class="btn btn-primary btn-sm">Unggah</button>
                                </form>
                                @if($rx->document_path)
                                    <a class="btn btn-light btn-sm mt-1" href="{{ route('pharmacy.prescriptions.document.download', $rx) }}"><i class="bi bi-download"></i> Unduh</a>
                                    <div class="small text-muted">{{ $rx->document_original_name }} · {{ $rx->document_uploaded_at?->format('Y-m-d H:i') }}</div>
                                @endif
                            </details>
                        @elseif($rx->document_path)
                            <a class="btn btn-light btn-sm mt-1" href="{{ route('pharmacy.prescriptions.document.download', $rx) }}"><i class="bi bi-download"></i> Unduh</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada resep.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $prescriptions->links() }}</div>
</div>
@push('scripts')
<script>
(function(){
  var i = 1;
  var btn = document.getElementById('addRxItem');
  if (!btn) return;
  btn.addEventListener('click', function(){
    var box = document.getElementById('rxItems');
    var first = box.firstElementChild.cloneNode(true);
    var wrapper = document.createElement('div'); wrapper.className = 'col-12 row g-2';
    Array.prototype.forEach.call(first.children, function(el){ wrapper.appendChild(el); });
    Array.prototype.forEach.call(wrapper.querySelectorAll('input,select'), function(el){
      if (el.name) el.name = el.name.replace('[0]', '['+i+']');
      if (el.type !== 'number') el.value = '';
    });
    box.appendChild(wrapper); i++;
  });
})();
</script>
@endpush
@endsection
