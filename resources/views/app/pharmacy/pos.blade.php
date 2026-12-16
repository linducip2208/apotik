@extends('app.layout')
@section('title','POS Farmasi')
@section('content')
<div class="page-header">
    <div>
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li><li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li><li class="breadcrumb-item active">POS Farmasi</li></ol>
        <h1 class="page-title">POS Farmasi</h1>
        <p class="page-subtitle">Penjualan batch FEFO, verifikasi resep, dan pembayaran cepat.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId===$o->id)>{{ $o->name }}</option>@endforeach
            </select>
        </form>
        <a href="/app/pharmacy/returns?outlet_id={{ $outletId }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i> Retur</a>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title h6 mb-0">Katalog obat tersedia</h2></div>
            <div class="card-body">
                <div class="input-icon mb-3"><i class="bi bi-search"></i>
                    <input type="search" id="phSearch" class="form-control" placeholder="Cari nama / SKU / barcode / generik...">
                </div>
                <div class="table-responsive" style="max-height:460px;overflow:auto">
                    <table class="table table-hover align-middle mb-0" id="phProductTable">
                        <thead><tr><th>Obat</th><th>Klas</th><th class="table-num">Stok</th><th class="table-num">Harga</th><th></th></tr></thead>
                        <tbody>
                        @forelse($productsData as $p)
                            <tr data-search="{{ strtolower($p['name'].' '.$p['sku'].' '.$p['barcode'].' '.$p['class']) }}">
                                <td><strong>{{ $p['name'] }}</strong><span class="d-block small text-muted">{{ $p['sku'] }} · {{ $p['unit'] }}</span></td>
                                <td><span class="badge bg-{{ $p['controlled'] ? 'danger' : ($p['requires_rx'] ? 'warning' : 'secondary') }}">{{ $p['class'] }}</span></td>
                                <td class="table-num">{{ rtrim(rtrim(number_format((float)$p['stock'],3,',','.'),'0'),',') }}</td>
                                <td class="table-num">Rp {{ number_format((float)$p['price'],0,',','.') }}</td>
                                <td class="text-end"><button type="button" class="btn btn-primary btn-sm" data-add-product="{{ $p['id'] }}" @disabled($p['requires_rx'])>Tambah</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada obat dengan stok tersedia di outlet ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mt-2 mb-0">Obat wajib resep ditambahkan lewat panel resep terverifikasi di kanan.</p>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Transaksi hari ini</h2></div>
            <div class="table-responsive"><table class="table table-sm mb-0"><tbody>
                @forelse($todayOrders as $o)
                    <tr><td><a href="/app/orders/{{ $o->id }}/receipt">{{ $o->order_number }}</a></td><td class="table-num">Rp {{ number_format((float)$o->total_amount,0,',','.') }}</td><td class="text-muted small">{{ $o->created_at?->format('H:i') }}</td></tr>
                @empty
                    <tr><td class="text-muted text-center py-3">Belum ada transaksi hari ini.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title h6 mb-0">Resep terverifikasi</h2></div>
            <div class="card-body">
                @if(count($rxData))
                    <select id="phRxSelect" class="form-select mb-2">
                        <option value="">— Tanpa resep (obat bebas) —</option>
                        @foreach($rxData as $r)
                            <option value="{{ $r['id'] }}">{{ $r['number'] }} — {{ $r['patient'] }} ({{ $r['practitioner'] }})</option>
                        @endforeach
                    </select>
                    <div id="phRxItems" class="list-group list-group-flush"></div>
                @else
                    <p class="text-muted small mb-0">Belum ada resep terverifikasi di outlet ini. <a href="/app/pharmacy/prescriptions">Kelola resep</a>.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center"><h2 class="card-title h6 mb-0">Keranjang</h2><span class="badge bg-primary" id="phCartCount">0</span></div>
            <div class="card-body">
                <div id="phCartEmpty" class="text-muted small">Keranjang kosong.</div>
                <table class="table table-sm align-middle d-none" id="phCartTable">
                    <thead><tr><th>Item</th><th class="table-num">Qty</th><th class="table-num">Subtotal</th><th></th></tr></thead>
                    <tbody id="phCartBody"></tbody>
                </table>
                <div class="d-flex justify-content-between border-top pt-2 mt-2"><strong>Total</strong><strong id="phTotal">Rp 0</strong></div>

                <form method="POST" action="{{ route('pharmacy.pos.checkout') }}" id="phCheckoutForm" class="mt-3">
                    @csrf
                    <input type="hidden" name="outlet_id" value="{{ $outletId }}">
                    <input type="hidden" name="prescription_id" id="phPrescriptionId" value="">
                    <input type="hidden" name="client_uuid" value="{{ old('client_uuid', \Illuminate\Support\Str::uuid()) }}">
                    <div id="phCartInputs"></div>
                    <div class="mb-2">
                        <label class="form-label">Metode pembayaran *</label>
                        <select name="payment_method_id" class="form-select" required>
                            @forelse($paymentMethods as $pm)<option value="{{ $pm->id }}">{{ $pm->name }}</option>
                            @empty<option value="">Belum ada metode pembayaran</option>@endforelse
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Uang diterima (Rp) *</label>
                        <input type="number" name="paid_amount" id="phPaid" class="form-control" min="0" step="1" required>
                    </div>
                    <div class="d-flex justify-content-between small mb-2"><span>Kembalian</span><strong id="phChange">Rp 0</strong></div>
                    <button type="submit" class="btn btn-success w-100" id="phSubmit" disabled><i class="bi bi-check-circle"></i> Proses pembayaran</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function(){
  const PRODUCTS = @json($productsData);
  const RXS = @json($rxData);
  const cart = [];
  const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const productById = id => PRODUCTS.find(p => p.id === +id);
  const rxById = id => RXS.find(r => r.id === +id);

  const table = document.getElementById('phProductTable');
  document.getElementById('phSearch').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    table.querySelectorAll('tbody tr[data-search]').forEach(tr => {
      tr.style.display = tr.dataset.search.includes(q) ? '' : 'none';
    });
  });

  function addLine(data){
    const key = data.product_id + '|' + (data.prescription_item_id || '');
    const existing = cart.find(l => l.key === key);
    if (existing) { existing.qty += 1; }
    else { cart.push(Object.assign({key, qty: 1}, data)); }
    render();
  }

  table.querySelectorAll('[data-add-product]').forEach(btn => btn.addEventListener('click', function(){
    const p = productById(this.dataset.addProduct);
    if (!p) return;
    addLine({product_id: p.id, name: p.name, price: p.price, unit: p.unit, max: p.stock, prescription_item_id: null});
  }));

  const rxSelect = document.getElementById('phRxSelect');
  const rxItemsBox = document.getElementById('phRxItems');
  function renderRx(){
    rxItemsBox.innerHTML = '';
    document.getElementById('phPrescriptionId').value = rxSelect ? rxSelect.value : '';
    const rx = rxSelect ? rxById(rxSelect.value) : null;
    if (!rx) return;
    rx.items.forEach(item => {
      const p = productById(item.product_id);
      const price = p ? p.price : 0;
      const row = document.createElement('div');
      row.className = 'list-group-item px-0 d-flex justify-content-between align-items-center';
      row.innerHTML = '<div><strong>' + item.name + '</strong><span class="d-block small text-muted">Sisa resep: ' + item.remaining + '</span></div><button type="button" class="btn btn-light btn-sm">Tambah</button>';
      row.querySelector('button').addEventListener('click', function(){
        addLine({product_id: item.product_id, name: item.name,
          price: price, unit: p ? p.unit : 'unit', max: item.remaining,
          prescription_item_id: item.prescription_item_id});
      });
      rxItemsBox.appendChild(row);
    });
  }
  if (rxSelect) rxSelect.addEventListener('change', renderRx);

  function render(){
    const body = document.getElementById('phCartBody');
    const inputs = document.getElementById('phCartInputs');
    const tableEl = document.getElementById('phCartTable');
    const empty = document.getElementById('phCartEmpty');
    body.innerHTML = ''; inputs.innerHTML = '';
    let total = 0;
    cart.forEach((line, idx) => {
      const sub = line.price * line.qty;
      total += sub;
      const tr = document.createElement('tr');
      tr.innerHTML = '<td>' + line.name + '<span class="d-block small text-muted">' + line.unit + '</span></td>' +
        '<td class="table-num"><input type="number" min="1" max="' + Math.max(1, Math.floor(line.max || 1000)) + '" value="' + line.qty + '" class="form-control form-control-sm text-end" style="width:72px" data-qty="' + idx + '"></td>' +
        '<td class="table-num">' + rupiah(sub) + '</td>' +
        '<td><button type="button" class="btn btn-light btn-sm" data-remove="' + idx + '"><i class="bi bi-x"></i></button></td>';
      body.appendChild(tr);
      ['product_id','qty','prescription_item_id'].forEach(field => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'items[' + idx + '][' + field + ']';
        inp.value = field === 'qty' ? line.qty : (line[field] || '');
        inputs.appendChild(inp);
      });
    });
    body.querySelectorAll('[data-remove]').forEach(b => b.addEventListener('click', function(){
      cart.splice(+this.dataset.remove, 1); render();
    }));
    body.querySelectorAll('[data-qty]').forEach(inp => inp.addEventListener('change', function(){
      const i = +this.dataset.qty;
      const val = Math.max(1, Math.min(parseInt(this.value || 1, 10), Math.floor(cart[i].max || 1000)));
      cart[i].qty = val; render();
    }));
    tableEl.classList.toggle('d-none', cart.length === 0);
    empty.classList.toggle('d-none', cart.length > 0);
    document.getElementById('phCartCount').textContent = cart.reduce((a, l) => a + l.qty, 0);
    document.getElementById('phTotal').textContent = rupiah(total);
    document.getElementById('phSubmit').disabled = cart.length === 0;
    document.getElementById('phCheckoutForm').dataset.total = total;
    updateChange();
  }
  function updateChange(){
    const total = +(document.getElementById('phCheckoutForm').dataset.total || 0);
    const paid = +(document.getElementById('phPaid').value || 0);
    document.getElementById('phChange').textContent = rupiah(Math.max(0, paid - total));
  }
  document.getElementById('phPaid').addEventListener('input', updateChange);
  document.getElementById('phCheckoutForm').addEventListener('submit', function(e){
    if (!cart.length) { e.preventDefault(); return; }
    if (!confirm('Proses pembayaran transaksi farmasi ini?')) e.preventDefault();
  });
  renderRx();
})();
</script>
@endpush
