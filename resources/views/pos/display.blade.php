<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="8">
    <title>Display Pelanggan — {{ \App\Services\BrandService::name() }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/css/tabler.min.css') }}">
    <link rel="stylesheet" href="{{ asset('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <style>
        body { background: #0b2a25; color: #ecfdf5; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: system-ui, sans-serif; }
        .display-wrap { width: min(1100px, 94vw); }
        .display-card { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12); border-radius: 24px; padding: 32px; }
        .display-total { font-size: clamp(2.2rem, 6vw, 4.5rem); font-weight: 800; letter-spacing: -.03em; }
        .display-item { display: flex; justify-content: space-between; gap: 16px; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,.1); font-size: clamp(1rem, 2vw, 1.35rem); }
    </style>
</head>
<body>
<div class="display-wrap">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="avatar bg-teal text-white"><i class="bi bi-heart-pulse fs-3"></i></span>
            <div><div class="fs-3 fw-bold">{{ \App\Services\BrandService::name() }}</div><div class="text-white-50">Display Pelanggan</div></div>
        </div>
        <form method="GET" class="d-flex gap-2">
            <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outletId == $o->id)>{{ $o->name }}</option>@endforeach
            </select>
        </form>
    </div>
    <div class="display-card">
        @if($order)
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
            <div><div class="text-white-50 text-uppercase small">Nomor transaksi</div><div class="fs-2 fw-bold">{{ $order->order_number }}</div></div>
            <div class="text-end"><div class="text-white-50 text-uppercase small">Total</div><div class="display-total">{{ tillora_rp($order->total_amount) }}</div></div>
        </div>
        <div>
            @foreach($order->orderItems as $item)
            <div class="display-item"><span>{{ $item->quantity }}× {{ $item->product?->name ?? 'Item' }}</span><strong>{{ tillora_rp($item->subtotal) }}</strong></div>
            @endforeach
        </div>
        <div class="d-flex flex-wrap gap-2 mt-4">
            @foreach($order->payments as $p)<span class="badge bg-teal-lt fs-6">{{ $p->paymentMethod?->name ?? 'Bayar' }}: {{ tillora_rp($p->amount) }}</span>@endforeach
            <span class="badge bg-{{ $order->payment_status === 'paid' ? 'success' : 'warning' }}-lt fs-6">{{ $order->payment_status }}</span>
        </div>
        @else
        <div class="text-center py-5">
            <i class="bi bi-receipt fs-1 text-white-50"></i>
            <div class="fs-3 fw-bold mt-3">Selamat datang</div>
            <div class="text-white-50">Transaksi terbaru hari ini akan tampil di sini.</div>
        </div>
        @endif
    </div>
</div>
</body>
</html>
