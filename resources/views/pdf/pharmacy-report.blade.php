<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1f2937; margin: 18px; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #1d4ed8; }
        .meta { color: #6b7280; margin-bottom: 14px; font-size: 11px; }
        h2 { font-size: 13px; margin: 16px 0 6px; color: #111827; border-bottom: 1px solid #dbeafe; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #eff6ff; font-weight: bold; }
        td.num, th.num { text-align: right; }
        .summary td:first-child { width: 45%; color: #374151; }
        .empty { color: #6b7280; font-style: italic; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">Outlet: {{ $outletName }} &middot; Periode: {{ $period }} &middot; Dicetak: {{ now()->format('Y-m-d H:i') }}</div>

    @if(!empty($summary))
        <h2>Ringkasan</h2>
        <table class="summary">
            <tbody>
            @foreach($summary as $label => $value)
                <tr><td>{{ $label }}</td><td class="num">{{ is_numeric($value) ? number_format((float) $value, 2, ',', '.') : $value }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @foreach($tables as $table)
        <h2>{{ $table['title'] }}</h2>
        @if(empty($table['rows']))
            <p class="empty">Tidak ada data.</p>
        @else
            <table>
                <thead><tr>@foreach($table['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach($table['rows'] as $row)
                    <tr>@foreach($row as $cell)<td class="{{ is_numeric($cell) ? 'num' : '' }}">{{ $cell }}</td>@endforeach</tr>
                @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>
