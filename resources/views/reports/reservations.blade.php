<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Reservasi {{ $from->format('d-m-Y') }} s.d. {{ $until->format('d-m-Y') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 24px; }
        .header { text-align: center; border-bottom: 3px double #111; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 20px; letter-spacing: 1px; }
        .header p { margin: 2px 0; }
        h2 { font-size: 14px; margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f3f3; }
        .right { text-align: right; }
        .summary { display: flex; gap: 12px; flex-wrap: wrap; }
        .summary div { border: 1px solid #555; padding: 8px 12px; min-width: 150px; }
        .summary strong { display: block; font-size: 16px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .signature { margin-top: 40px; width: 220px; margin-left: auto; text-align: center; }
        .toolbar { margin-bottom: 16px; }
        .toolbar button { padding: 8px 16px; cursor: pointer; }
        @media print { .toolbar { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>

<div class="header">
    <h1>THE CLIMIS BARBERSHOP</h1>
    <p>Laporan Reservasi Pelanggan</p>
    <p>Periode: {{ $from->translatedFormat('d F Y') }} s.d. {{ $until->translatedFormat('d F Y') }}@if ($status) | Status: {{ $status->getLabel() }}@endif @if ($branch) | Cabang: {{ $branch->name }}@endif</p>
</div>

<div class="summary">
    <div>Total Reservasi<strong>{{ $reservations->count() }}</strong></div>
    @foreach ($statusCounts as $label => $count)
        <div>{{ $label }}<strong>{{ $count }}</strong></div>
    @endforeach
    <div>Pendapatan (Selesai)<strong>Rp {{ number_format($revenue, 0, ',', '.') }}</strong></div>
    <div>Rata-rata Rating<strong>{{ $averageRating ? number_format($averageRating, 1, ',', '.').' / 5' : '-' }}</strong></div>
</div>

<h2>Rincian Reservasi</h2>
<table>
    <thead>
    <tr>
        <th>No</th>
        <th>Kode</th>
        <th>Tanggal</th>
        <th>Jam</th>
        <th>Pelanggan</th>
        <th>No. HP</th>
        <th>Cabang</th>
        <th>Layanan</th>
        <th>Kapster</th>
        <th>Status</th>
        <th class="right">Harga</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($reservations as $reservation)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $reservation->code }}</td>
            <td>{{ $reservation->reservation_date->format('d/m/Y') }}</td>
            <td>{{ substr($reservation->start_time, 0, 5) }} - {{ substr($reservation->end_time, 0, 5) }}</td>
            <td>{{ $reservation->user->name }}</td>
            <td>{{ $reservation->user->phone ?? '-' }}</td>
            <td>{{ $reservation->branch?->name ?? '-' }}</td>
            <td>{{ $reservation->items->pluck('service.name')->implode(' + ') }}{{ $reservation->isRewardRedemption() ? ' (tukar poin)' : '' }}</td>
            <td>{{ $reservation->barber->name }}</td>
            <td>{{ $reservation->status->getLabel() }}</td>
            <td class="right">{{ number_format($reservation->price, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td colspan="11" style="text-align:center">Tidak ada data reservasi pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>

@if (! $branch && $byBranch->count() > 1)
    <h2>Rekap per Cabang (Selesai)</h2>
    <table>
        <thead><tr><th>Cabang</th><th class="right">Jumlah</th><th class="right">Pendapatan</th></tr></thead>
        <tbody>
        @foreach ($byBranch as $name => $row)
            <tr><td>{{ $name ?: '-' }}</td><td class="right">{{ $row['count'] }}</td><td class="right">{{ number_format($row['revenue'], 0, ',', '.') }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif

<div class="grid">
    <div>
        <h2>Rekap per Kapster (Selesai)</h2>
        <table>
            <thead><tr><th>Kapster</th><th class="right">Jumlah</th><th class="right">Pendapatan</th></tr></thead>
            <tbody>
            @forelse ($byBarber as $name => $row)
                <tr><td>{{ $name }}</td><td class="right">{{ $row['count'] }}</td><td class="right">{{ number_format($row['revenue'], 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="3" style="text-align:center">-</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div>
        <h2>Rekap per Layanan (Selesai)</h2>
        <p style="margin:0 0 4px;font-size:11px">Satu reservasi bisa berisi beberapa layanan.</p>
        <table>
            <thead><tr><th>Layanan</th><th class="right">Jumlah</th><th class="right">Pendapatan</th></tr></thead>
            <tbody>
            @forelse ($byService as $name => $row)
                <tr><td>{{ $name }}</td><td class="right">{{ $row['count'] }}</td><td class="right">{{ number_format($row['revenue'], 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="3" style="text-align:center">-</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="signature">
    <p>{{ now()->translatedFormat('d F Y') }}</p>
    <p>Mengetahui,</p>
    <br><br><br>
    <p><strong>{{ auth()->user()->name }}</strong></p>
</div>
</body>
</html>
