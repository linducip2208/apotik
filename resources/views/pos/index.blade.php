@extends('app.layout')
@section('title', 'POS Apotek Full')

@section('content')
@php
    $pmData = $paymentMethods->map(fn ($pm) => ['id' => $pm->id, 'name' => $pm->name, 'code' => $pm->code])->values();
    $customerData = $customers->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone])->values();
@endphp
<div class="page-header mb-3">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/pharmacy">Farmasi</a></li>
            <li class="breadcrumb-item active" aria-current="page">POS Full</li>
        </ol></nav>
        <h1 class="page-title">POS Apotek</h1>
        <p class="page-subtitle">Kasir cepat dengan FEFO, resep terverifikasi, split payment, hold cart, shift kasir, dan antrean offline.</p>
    </div>
    <div class="page-actions">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId == $o->id)>{{ $o->name }}</option>@endforeach
            </select>
        </form>
        <a href="{{ route('pos.display', ['outlet_id' => $outletId]) }}" target="_blank" rel="noopener" class="btn btn-light"><i class="bi bi-display"></i> Display Pelanggan</a>
        <a href="/app/pharmacy/pos?outlet_id={{ $outletId }}" class="btn btn-light"><i class="bi bi-grid"></i> POS Sederhana</a>
    </div>
</div>

@if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-3 align-items-start">
    <div class="col-xl-7">
        <div class="card mb-3">
            <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span id="posOnlineDot" class="badge bg-success">Online</span>
                    <span class="small text-muted" id="posQueueInfo">Antrean offline: 0</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if($shift)
                    <span class="small fw-semibold text-success"><i class="bi bi-safe"></i> Shift terbuka sejak {{ $shift->opened_at?->format('H:i') }} · Kas awal Rp {{ number_format((float)$shift->opening_cash, 0, ',', '.') }}</span>
                    <details class="d-inline-block">
                        <summary class="btn btn-sm btn-light">Tutup shift</summary>
                        <form method="POST" action="{{ route('pos.shifts.close', $shift) }}" class="mt-2 d-flex flex-wrap gap-2 align-items-end">
                            @csrf
                            <div><label class="form-label small mb-1">Kas akhir (Rp)</label><input type="number" name="closing_cash" min="0" step="1" class="form-control form-control-sm" required></div>
                            <button class="btn btn-sm btn-danger" type="submit">Simpan tutup</button>
                        </form>
                    </details>
                    @else
                    <form method="POST" action="{{ route('pos.shifts.open') }}" class="d-flex flex-wrap gap-2 align-items-end">
                        @csrf
                        <input type="hidden" name="outlet_id" value="{{ $outletId }}">
                        <div><label class="form-label small mb-1">Kas awal (Rp)</label><input type="number" name="opening_cash" min="0" step="1" value="0" class="form-control form-control-sm" required></div>
                        <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-safe"></i> Buka shift</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small mb-1">Cari obat (nama / SKU / barcode / generik)</label>
                        <div class="input-icon"><i class="bi bi-search"></i><input type="search" id="posSearch" class="form-control" placeholder="Ketik untuk mencari..." autocomplete="off"></div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Scan barcode lalu Enter</label>
                        <div class="input-icon"><i class="bi bi-upc-scan"></i><input type="text" id="posBarcode" class="form-control" placeholder="Scan / ketik barcode..." autocomplete="off"></div>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:390px;overflow:auto">
                    <table class="table table-hover align-middle mb-0" id="posProductTable">
                        <thead class="sticky-top bg-white"><tr><th>Obat</th><th>Klasifikasi</th><th class="table-num">Stok</th><th class="table-num">Harga</th><th></th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="small text-muted mt-2">Obat wajib resep (keras/narkotika/psikotropika/prekursor) ditambahkan dari panel resep terverifikasi.</div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center"><h2 class="card-title h6 mb-0">Resep terverifikasi</h2><a class="small" href="/app/pharmacy/prescriptions?outlet_id={{ $outletId }}">Kelola</a></div>
                    <div class="card-body">
                        <select id="posRxSelect" class="form-select form-select-sm mb-2">
                            <option value="">— Tanpa resep (obat bebas) —</option>
                            @foreach($rxData as $r)
                            <option value="{{ $r['id'] }}">{{ $r['number'] }} — {{ $r['patient'] }} ({{ $r['practitioner'] }})</option>
                            @endforeach
                        </select>
                        <div id="posRxItems" class="list-group list-group-flush small"></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title h6 mb-0">Keranjang ditahan</h2></div>
                    <div class="card-body">
                        @forelse($holds as $hold)
                        <div class="d-flex align-items-center justify-content-between gap-2 border-bottom py-2">
                            <div class="small"><strong>{{ $hold['label'] }}</strong><br><span class="text-muted">{{ $hold['created_at'] }}</span></div>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-light btn-sm" data-resume-hold="{{ $hold['id'] }}">Lanjutkan</button>
                                <form method="POST" action="{{ route('pos.holds.destroy', $hold['id']) }}" onsubmit="return confirm('Hapus keranjang tahanan ini?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-danger" type="submit"><i class="bi bi-trash"></i></button></form>
                            </div>
                        </div>
                        @empty
                        <p class="small text-muted mb-0">Belum ada keranjang ditahan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0">Transaksi hari ini</h2></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>No</th><th class="table-num">Total</th><th>Waktu</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse($todayOrders as $o)
                    <tr>
                        <td><a href="/app/orders/{{ $o->id }}/receipt" target="_blank" rel="noopener">{{ $o->order_number }}</a></td>
                        <td class="table-num">Rp {{ number_format((float)$o->total_amount, 0, ',', '.') }}</td>
                        <td class="small text-muted">{{ $o->created_at?->format('H:i') }}</td>
                        <td><span class="badge bg-{{ $o->order_status === 'cancelled' ? 'danger' : 'success' }}">{{ $o->order_status }}</span></td>
                        <td class="text-end">
                            @if($o->order_status !== 'cancelled')
                            <form method="POST" action="{{ route('pos.orders.void', $o) }}" onsubmit="return confirm('Batalkan transaksi dan pulihkan stok?')">@csrf<button class="btn btn-ghost btn-sm text-danger" type="submit">Void</button></form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada transaksi hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center"><h2 class="card-title h6 mb-0">Keranjang</h2><span class="badge bg-primary" id="posCartCount">0</span></div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small mb-1">Pelanggan / pasien</label>
                        <select id="posCustomer" class="form-select form-select-sm">
                            <option value="">— Umum —</option>
                            @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small mb-1">Catatan</label>
                        <input id="posNotes" class="form-control form-control-sm" maxlength="500" placeholder="Opsional">
                    </div>
                </div>

                <div id="posCartEmpty" class="text-muted small py-3">Keranjang kosong. Pilih obat di kiri atau scan barcode.</div>
                <table class="table table-sm align-middle d-none" id="posCartTable">
                    <thead><tr><th>Item</th><th class="table-num" style="width:75px">Qty</th><th class="table-num" style="width:90px">Disk %</th><th class="table-num">Subtotal</th><th></th></tr></thead>
                    <tbody id="posCartBody"></tbody>
                </table>

                <div class="border-top pt-2 mt-2 small">
                    <div class="d-flex justify-content-between"><span>Subtotal</span><strong id="posSubtotal">Rp 0</strong></div>
                    <div class="d-flex justify-content-between"><span>Diskon</span><strong id="posDiscount" class="text-danger">Rp 0</strong></div>
                    <div class="d-flex justify-content-between fs-5 mt-1"><span>Total</span><strong id="posTotal">Rp 0</strong></div>
                </div>

                <form method="POST" action="{{ route('pos.checkout') }}" id="posCheckoutForm" class="mt-3">
                    @csrf
                    <input type="hidden" name="outlet_id" value="{{ $outletId }}">
                    <input type="hidden" name="client_uuid" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <input type="hidden" name="customer_id" id="posCustomerInput" value="">
                    <input type="hidden" name="prescription_id" id="posPrescriptionId" value="">
                    <input type="hidden" name="notes" id="posNotesInput" value="">
                    <input type="hidden" name="use_tax" value="0">
                    <div id="posCartInputs"></div>

                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small mb-0">Pembayaran (bisa split) *</label>
                        <button type="button" class="btn btn-light btn-sm" id="posAddPayment"><i class="bi bi-plus-lg"></i> Metode</button>
                    </div>
                    <div id="posPayments"></div>

                    <div class="border-top pt-2 mt-2 small">
                        <div class="d-flex justify-content-between"><span>Dibayar</span><strong id="posPaid">Rp 0</strong></div>
                        <div class="d-flex justify-content-between"><span>Sisa / kembalian</span><strong id="posRemaining">Rp 0</strong></div>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit" class="btn btn-success btn-lg" id="posSubmit" disabled><i class="bi bi-check-circle"></i> Proses Pembayaran</button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-light flex-fill" id="posHoldBtn"><i class="bi bi-pause-circle"></i> Hold Cart</button>
                            <button type="button" class="btn btn-light flex-fill" id="posResetBtn"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const PRODUCTS = @json($products);
    const RXS = @json($rxData);
    const PAYMENT_METHODS = @json($pmData);
    const HOLDS = @json($holds);
    const CUSTOMERS = @json($customerData);
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const OUTLET_ID = @json($outletId);
    const QUEUE_KEY = 'pos_apotek_offline_queue_v1';
    const cart = [];
    let payments = [{ method_id: PAYMENT_METHODS[0]?.id || '', amount: '' }];
    let activeRx = null;

    const rupiah = n => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
    const el = id => document.getElementById(id);
    const productById = id => PRODUCTS.find(p => p.id === Number(id));
    const rxById = id => RXS.find(r => r.id === Number(id));

    function searchableProduct(p) {
        return (p.name + ' ' + (p.sku || '') + ' ' + (p.barcode || '') + ' ' + (p.class || '')).toLowerCase();
    }
    function renderProducts() {
        const q = (el('posSearch').value || '').toLowerCase().trim();
        const tbody = el('posProductTable').querySelector('tbody');
        const rows = PRODUCTS.filter(p => !q || searchableProduct(p).includes(q)).slice(0, 200);
        tbody.innerHTML = rows.map(p => {
            const badge = p.controlled ? 'danger' : (p.requires_rx ? 'warning text-dark' : 'secondary');
            return `<tr>
                <td><strong>${p.name}</strong><span class="d-block small text-muted">${p.sku || ''} · ${p.unit}</span></td>
                <td><span class="badge bg-${badge}">${p.class || '-'}</span></td>
                <td class="table-num">${Number(p.stock).toLocaleString('id-ID', {maximumFractionDigits: 3})}</td>
                <td class="table-num">${rupiah(p.price)}</td>
                <td class="text-end"><button type="button" class="btn btn-primary btn-sm" data-add-product="${p.id}" ${p.requires_rx ? 'disabled title="Perlu resep terverifikasi"' : ''}>Tambah</button></td>
            </tr>`;
        }).join('') || '<tr><td colspan="5" class="text-center text-muted py-4">Produk tidak ditemukan.</td></tr>';
        tbody.querySelectorAll('[data-add-product]').forEach(btn => btn.addEventListener('click', () => {
            const p = productById(btn.dataset.addProduct);
            if (p && !p.requires_rx) addLine({ product_id: p.id, name: p.name, price: p.price, unit: p.unit, max: p.stock, prescription_item_id: null });
        }));
    }

    function renderRx() {
        const sel = el('posRxSelect');
        const box = el('posRxItems');
        box.innerHTML = '';
        activeRx = sel.value ? rxById(sel.value) : null;
        el('posPrescriptionId').value = activeRx ? activeRx.id : '';
        if (!activeRx) return;
        activeRx.items.forEach(item => {
            const p = productById(item.product_id);
            const price = p ? p.price : 0;
            const row = document.createElement('div');
            row.className = 'list-group-item px-0 d-flex justify-content-between align-items-center';
            row.innerHTML = `<div><strong>${item.name}</strong><span class="d-block small text-muted">Sisa resep: ${item.remaining}</span></div><button type="button" class="btn btn-light btn-sm">Tambah</button>`;
            row.querySelector('button').addEventListener('click', () => addLine({
                product_id: item.product_id, name: item.name, price, unit: p ? p.unit : 'unit', max: item.remaining,
                prescription_item_id: item.prescription_item_id, prescription_id: activeRx.id,
            }));
            box.appendChild(row);
        });
    }

    function addLine(data) {
        const key = data.product_id + '|' + (data.prescription_item_id || '');
        const existing = cart.find(l => l.key === key);
        if (existing) existing.qty = Math.min(existing.qty + 1, Math.max(1, Math.floor(existing.max || 1000)));
        else cart.push(Object.assign({ key, qty: 1, discount_percent: 0 }, data));
        render();
    }

    function render() {
        const body = el('posCartBody');
        const inputs = el('posCartInputs');
        body.innerHTML = '';
        inputs.innerHTML = '';
        let subtotal = 0, discount = 0;
        cart.forEach((line, idx) => {
            const gross = line.price * line.qty;
            const disc = gross * (Number(line.discount_percent) || 0) / 100;
            subtotal += gross;
            discount += disc;
            const tr = document.createElement('tr');
            tr.innerHTML = `<td>${line.name}<span class="d-block small text-muted">${line.unit}${line.prescription_item_id ? ' · resep' : ''}</span></td>
                <td><input type="number" min="1" max="${Math.max(1, Math.floor(line.max || 1000))}" value="${line.qty}" class="form-control form-control-sm text-end" data-qty="${idx}"></td>
                <td><input type="number" min="0" max="100" step="0.5" value="${line.discount_percent || 0}" class="form-control form-control-sm text-end" data-disc="${idx}"></td>
                <td class="table-num">${rupiah(gross - disc)}</td>
                <td><button type="button" class="btn btn-light btn-sm" data-remove="${idx}"><i class="bi bi-x"></i></button></td>`;
            body.appendChild(tr);
            [['product_id', line.product_id], ['quantity', line.qty], ['discount_percent', line.discount_percent || 0], ['prescription_item_id', line.prescription_item_id || '']].forEach(([field, val]) => {
                const inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = `items[${idx}][${field}]`; inp.value = val;
                inputs.appendChild(inp);
            });
        });
        body.querySelectorAll('[data-qty]').forEach(inp => inp.addEventListener('change', function () {
            const i = Number(this.dataset.qty);
            cart[i].qty = Math.max(1, Math.min(parseInt(this.value || 1, 10), Math.floor(cart[i].max || 1000)));
            render();
        }));
        body.querySelectorAll('[data-disc]').forEach(inp => inp.addEventListener('change', function () {
            const i = Number(this.dataset.disc);
            cart[i].discount_percent = Math.max(0, Math.min(100, Number(this.value || 0)));
            render();
        }));
        body.querySelectorAll('[data-remove]').forEach(btn => btn.addEventListener('click', function () {
            cart.splice(Number(this.dataset.remove), 1); render();
        }));
        el('posCartTable').classList.toggle('d-none', cart.length === 0);
        el('posCartEmpty').classList.toggle('d-none', cart.length > 0);
        el('posCartCount').textContent = String(cart.reduce((a, l) => a + l.qty, 0));
        el('posSubtotal').textContent = rupiah(subtotal);
        el('posDiscount').textContent = '-' + rupiah(discount);
        el('posTotal').textContent = rupiah(subtotal - discount);
        el('posSubmit').disabled = cart.length === 0;
        el('posCheckoutForm').dataset.total = String(subtotal - discount);
        renderPayments();
    }

    function renderPayments() {
        const wrap = el('posPayments');
        wrap.innerHTML = '';
        payments.forEach((p, idx) => {
            const row = document.createElement('div');
            row.className = 'd-flex gap-2 mb-2';
            row.innerHTML = `<select class="form-select form-select-sm" data-pm="${idx}">${PAYMENT_METHODS.map(pm => `<option value="${pm.id}" ${Number(pm.id) === Number(p.method_id) ? 'selected' : ''}>${pm.name}</option>`).join('')}</select>
                <input type="number" min="0" step="1" class="form-control form-control-sm text-end" data-pa="${idx}" value="${p.amount}" placeholder="Nominal">
                ${payments.length > 1 ? `<button type="button" class="btn btn-light btn-sm" data-pdel="${idx}"><i class="bi bi-x"></i></button>` : ''}`;
            wrap.appendChild(row);
        });
        wrap.querySelectorAll('[data-pm]').forEach(sel => sel.addEventListener('change', function () { payments[Number(this.dataset.pm)].method_id = Number(this.value); }));
        wrap.querySelectorAll('[data-pa]').forEach(inp => inp.addEventListener('input', function () { payments[Number(this.dataset.pa)].amount = this.value; updatePaid(); }));
        wrap.querySelectorAll('[data-pdel]').forEach(btn => btn.addEventListener('click', function () { payments.splice(Number(this.dataset.pdel), 1); renderPayments(); }));
        updatePaid();
        // hidden inputs for payments
        const form = el('posCheckoutForm');
        form.querySelectorAll('.pos-payment-input').forEach(n => n.remove());
        payments.forEach((p, idx) => {
            [['payment_method_id', p.method_id], ['amount', p.amount || 0]].forEach(([field, val]) => {
                const inp = document.createElement('input'); inp.type = 'hidden'; inp.className = 'pos-payment-input'; inp.name = `payments[${idx}][${field}]`; inp.value = val; form.appendChild(inp);
            });
        });
    }
    function updatePaid() {
        const paid = payments.reduce((a, p) => a + (Number(p.amount) || 0), 0);
        const total = Number(el('posCheckoutForm').dataset.total || 0);
        el('posPaid').textContent = rupiah(paid);
        const diff = paid - total;
        el('posRemaining').textContent = diff >= 0 ? 'Kembalian ' + rupiah(diff) : 'Kurang ' + rupiah(Math.abs(diff));
    }

    function resetCart() {
        cart.length = 0;
        payments = [{ method_id: PAYMENT_METHODS[0]?.id || '', amount: '' }];
        if (el('posRxSelect')) el('posRxSelect').value = '';
        activeRx = null; el('posPrescriptionId').value = '';
        if (el('posCustomer')) el('posCustomer').value = '';
        el('posNotes').value = '';
        el('posCartInputs').innerHTML = '';
        el('posRxItems').innerHTML = '';
        render();
    }

    function loadHold(hold) {
        const payload = hold.payload || {};
        resetCart();
        (payload.cart || []).forEach(line => cart.push(Object.assign({}, line)));
        if (payload.payments && payload.payments.length) payments = payload.payments;
        if (payload.customer_id && el('posCustomer')) el('posCustomer').value = payload.customer_id;
        if (payload.prescription_id && el('posRxSelect')) { el('posRxSelect').value = payload.prescription_id; renderRx(); el('posPrescriptionId').value = payload.prescription_id; }
        if (payload.notes) el('posNotes').value = payload.notes;
        render();
    }

    // Event wiring
    el('posSearch').addEventListener('input', renderProducts);
    el('posRxSelect').addEventListener('change', renderRx);
    el('posAddPayment').addEventListener('click', () => { payments.push({ method_id: PAYMENT_METHODS[0]?.id || '', amount: '' }); renderPayments(); });
    el('posResetBtn').addEventListener('click', () => { if (confirm('Kosongkan keranjang?')) resetCart(); });
    el('posCustomer').addEventListener('change', function () { el('posCustomerInput').value = this.value; });
    el('posNotes').addEventListener('input', function () { el('posNotesInput').value = this.value; });
    el('posBarcode').addEventListener('keydown', async function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const code = this.value.trim(); if (!code) return;
        this.value = '';
        try {
            const res = await fetch(`{{ url('/pos/barcode') }}/${encodeURIComponent(code)}?outlet_id=${OUTLET_ID}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) { alert((await res.json()).message || 'Barcode tidak ditemukan'); return; }
            const p = (await res.json()).data;
            if (p.requires_rx) { alert('Obat ini memerlukan resep terverifikasi apoteker.'); return; }
            addLine({ product_id: p.id, name: p.name, price: p.price, unit: p.unit, max: p.stock, prescription_item_id: null });
        } catch (err) { alert('Gagal mencari barcode. Periksa koneksi.'); }
    });

    document.querySelectorAll('[data-resume-hold]').forEach(btn => btn.addEventListener('click', function () {
        const hold = HOLDS.find(h => Number(h.id) === Number(this.dataset.resumeHold));
        if (hold) loadHold(hold);
    }));

    el('posHoldBtn').addEventListener('click', async function () {
        if (!cart.length) { alert('Keranjang masih kosong.'); return; }
        const label = prompt('Nama / label keranjang tahanan:', 'Tahan ' + new Date().toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit'}));
        if (label === null) return;
        const body = new FormData();
        body.append('_token', CSRF); body.append('outlet_id', OUTLET_ID); body.append('label', label);
        body.append('payload', JSON.stringify({ cart, payments, customer_id: el('posCustomer').value, prescription_id: el('posPrescriptionId').value, notes: el('posNotes').value }));
        try {
            const res = await fetch('{{ route('pos.holds.store') }}', { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }, body });
            if (res.ok) { location.reload(); } else { alert('Gagal menyimpan keranjang tahanan.'); }
        } catch (err) { alert('Offline: keranjang tahanan belum tersimpan.'); }
    });

    function queueCount() { try { return (JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]') || []).length; } catch (e) { return 0; } }
    function updateQueueInfo() { el('posQueueInfo').textContent = 'Antrean offline: ' + queueCount(); }
    function formEntries(form) { const entries = []; for (const [k, v] of new FormData(form).entries()) entries.push([k, String(v)]); return entries; }
    async function flushQueue() {
        if (!navigator.onLine) return;
        let queue = []; try { queue = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]') || []; } catch (e) {}
        while (queue.length) {
            const entries = queue[0];
            const body = new FormData(); entries.forEach(([k, v]) => body.append(k, v));
            try {
                const res = await fetch('{{ route('pos.checkout') }}', { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }, body });
                if (res.ok) { queue.shift(); localStorage.setItem(QUEUE_KEY, JSON.stringify(queue)); }
                else { break; }
            } catch (err) { break; }
        }
        updateQueueInfo();
    }
    function updateOnline() { el('posOnlineDot').textContent = navigator.onLine ? 'Online' : 'Offline'; el('posOnlineDot').className = 'badge bg-' + (navigator.onLine ? 'success' : 'danger'); }
    window.addEventListener('online', () => { updateOnline(); flushQueue(); });
    window.addEventListener('offline', updateOnline);

    el('posCheckoutForm').addEventListener('submit', function (e) {
        if (!cart.length) { e.preventDefault(); return; }
        if (!navigator.onLine) {
            e.preventDefault();
            const queue = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]') || [];
            queue.push(formEntries(this)); localStorage.setItem(QUEUE_KEY, JSON.stringify(queue));
            updateQueueInfo(); alert('Sedang offline. Transaksi masuk antrean dan akan dikirim otomatis saat online.');
            resetCart();
            return;
        }
        if (!confirm('Proses pembayaran transaksi ini?')) { e.preventDefault(); return; }
        payments.forEach((p, idx) => {
            const amountInput = document.querySelector(`[data-pa="${idx}"]`);
            if (p.method_id && (!Number(p.amount) || Number(p.amount) <= 0)) { p.amount = Number(el('posCheckoutForm').dataset.total || 0); }
        });
    });

    updateOnline(); updateQueueInfo(); renderProducts(); renderRx(); render();
    if (navigator.onLine) flushQueue();
})();
</script>
@endpush
