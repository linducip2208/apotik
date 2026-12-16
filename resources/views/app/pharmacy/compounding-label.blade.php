<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label Racikan {{ $label['preparation_number'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 18px; background: #f3f4f6; color: #111827; }
        .no-print { max-width: 560px; margin: 0 auto 12px; display: flex; justify-content: space-between; gap: 8px; }
        button, a { padding: 8px 14px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; color: #111827; text-decoration: none; cursor: pointer; font-size: 13px; }
        button { background: #2563eb; color: #fff; border-color: #2563eb; }
        .label { max-width: 560px; margin: 0 auto; background: #fff; border: 2px solid #111827; border-radius: 8px; padding: 16px 18px; }
        .head { display: flex; justify-content: space-between; border-bottom: 1px dashed #6b7280; padding-bottom: 8px; margin-bottom: 10px; }
        .head h1 { font-size: 15px; margin: 0; }
        .head small { color: #4b5563; font-size: 11px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 14px; font-size: 12px; margin-bottom: 10px; }
        .grid strong { display: block; color: #4b5563; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
        .name { font-size: 20px; font-weight: 700; margin: 6px 0 2px; }
        .type { font-size: 12px; color: #1d4ed8; font-weight: 600; margin-bottom: 10px; }
        ul { margin: 6px 0 12px; padding-left: 18px; font-size: 12px; }
        .note { font-size: 11px; color: #374151; border-top: 1px dashed #6b7280; padding-top: 8px; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none; }
            .label { border-width: 1px; border-radius: 0; max-width: none; }
        }
    </style>
</head>
<body>
<div class="no-print">
    <a href="/app/pharmacy/compounding?outlet_id={{ $preparation->outlet_id }}">&larr; Kembali</a>
    <button type="button" onclick="window.print()">Cetak Label</button>
</div>
<div class="label">
    <div class="head">
        <div><h1>{{ $label['outlet'] ?? 'Apotek' }}</h1><small>Label Racikan Farmasi</small></div>
        <div style="text-align:right"><strong>{{ $label['preparation_number'] }}</strong><small style="display:block">{{ $label['dispensed_at'] ? \Illuminate\Support\Carbon::parse($label['dispensed_at'])->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</small></div>
    </div>
    <div class="name">{{ $label['name'] }}</div>
    <div class="type">{{ $label['type'] }} &middot; {{ rtrim(rtrim(number_format((float) $label['quantity'], 3, ',', '.'), '0'), ',') }} {{ $label['unit_label'] ?: 'unit' }}</div>
    <div class="grid">
        <div><strong>Pasien</strong>{{ $label['patient_name'] ?: '-' }}</div>
        <div><strong>Dokter</strong>{{ $label['practitioner_name'] ?: '-' }}</div>
    </div>
    <strong style="font-size:11px;color:#4b5563;text-transform:uppercase;letter-spacing:.04em;">Komposisi</strong>
    <ul>
        @foreach($label['ingredients'] as $ingredient)
            <li>{{ $ingredient['name'] }} — {{ rtrim(rtrim(number_format((float) $ingredient['quantity'], 3, ',', '.'), '0'), ',') }}</li>
        @endforeach
    </ul>
    <div class="note">Simpan sesuai instruksi penyimpanan. Gunakan sesuai petunjuk dokter. Nomor racikan: {{ $label['preparation_number'] }}.</div>
</div>
</body>
</html>
