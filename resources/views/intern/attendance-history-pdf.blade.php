<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Presensi {{ $month }}</title>
    <style>
        body{font-family:Arial,sans-serif;color:#34413a;margin:28px;font-size:12px}h1{font-size:20px;margin:0 0 5px}p{color:#68756d;margin:0 0 20px}table{width:100%;border-collapse:collapse}th,td{padding:9px 8px;border-bottom:1px solid #dfe5e0;text-align:left}th{background:#eef2ee;color:#536258;font-size:10px}td{font-size:11px}.actions{margin-bottom:18px}button{border:0;border-radius:6px;background:#e8eee9;color:#405248;padding:9px 13px;cursor:pointer}@media print{body{margin:0}.actions{display:none}th{background:#eef2ee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
    </style>
</head>
<body>
    <div class="actions"><button onclick="window.print()">Simpan sebagai PDF</button></div>
    <h1>Riwayat Presensi</h1>
    <p>{{ $intern->name }} · Periode {{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month.'-01')->locale('id')->translatedFormat('F Y') }}</p>
    <table>
        <thead><tr><th>Tanggal</th><th>Sampai</th><th>Jadwal</th><th>Presensi masuk</th><th>Presensi pulang</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($historyRows as $row)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($row->record_date)->format('d-m-Y') }}</td>
                    <td>{{ $row->date_end ? \Illuminate\Support\Carbon::parse($row->date_end)->format('d-m-Y') : '—' }}</td>
                    <td>{{ $row->program }}</td>
                    <td>{{ $row->check_in ? \Illuminate\Support\Carbon::parse($row->check_in)->format('H:i') : '—' }}</td>
                    <td>{{ $row->check_out ? \Illuminate\Support\Carbon::parse($row->check_out)->format('H:i') : '—' }}</td>
                    <td>{{ $row->status === 'permission' ? 'Izin' : ($row->status === 'late' ? 'Terlambat' : 'Datang tepat waktu') }}{{ $row->departure_status === 'on_time' ? ' / Pulang tepat waktu' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada riwayat pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
