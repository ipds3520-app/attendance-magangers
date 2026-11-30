<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Presensi {{ $month }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:28px;background:#f5f6f5;color:#34423a;font-family:Arial,sans-serif;font-size:12px}.report{max-width:1100px;margin:0 auto;padding:28px;background:#fff;border:1px solid #e5e9e6;border-radius:14px}.report-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:20px}.eyebrow{color:#78867d;font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}.report h1{margin:7px 0;font-size:23px}.report-head p{margin:0;color:#78867d}.print-button{padding:10px 14px;border:1px solid #d7dfd9;border-radius:9px;background:#edf2ee;color:#52645a;font-size:11px;font-weight:700;cursor:pointer}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;text-align:left}th{padding:10px;background:#eef2ef;color:#5e6c63;font-size:10px}td{padding:10px;border-bottom:1px solid #e8ece9;vertical-align:top}tbody tr:nth-child(even){background:#fafbfa}.status{display:inline-block;padding:5px 8px;border-radius:20px;background:#eaf0eb;color:#5a7060;font-size:10px;font-weight:700}.status.late{background:#f1eee6;color:#7b6e50}.status.permission{background:#e9eef2;color:#5e6d7a}.empty{padding:35px;text-align:center;color:#78867d}
        @page{size:landscape;margin:12mm}@media print{body{padding:0;background:#fff;font-size:10px}.report{max-width:none;padding:0;border:0;border-radius:0}.print-button{display:none}th,tbody tr:nth-child(even){print-color-adjust:exact;-webkit-print-color-adjust:exact}tr{break-inside:avoid}}
    </style>
</head>
<body>
<main class="report">
    <header class="report-head">
        <div><span class="eyebrow">Attendance Magangers · Admin</span><h1>Riwayat Presensi</h1><p>Periode {{ \Illuminate\Support\Carbon::parse($month.'-01')->locale('id')->translatedFormat('F Y') }}</p></div>
        <button class="print-button" type="button" onclick="window.print()">Simpan sebagai PDF</button>
    </header>
    @if ($historyRows->isNotEmpty())
        <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Peserta</th><th>Email</th><th>Program</th><th>Presensi masuk</th><th>Presensi pulang</th><th>Status</th></tr></thead><tbody>
            @foreach ($historyRows as $row)
                @php($rowStatus = strtolower((string) $row->status))
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($row->record_date)->locale('id')->translatedFormat('d M Y') }}@if ($row->date_end && !\Illuminate\Support\Carbon::parse($row->record_date)->isSameDay($row->date_end))<br>s.d. {{ \Illuminate\Support\Carbon::parse($row->date_end)->locale('id')->translatedFormat('d M Y') }}@endif</td>
                    <td>{{ $row->intern_name ?: 'Peserta magang' }}</td><td>{{ $row->intern_email ?: '—' }}</td><td>{{ $row->program ?: 'Presensi' }}</td>
                    <td>{{ $row->check_in ? \Illuminate\Support\Carbon::parse($row->check_in)->format('H:i') : '—' }}</td><td>{{ $row->check_out ? \Illuminate\Support\Carbon::parse($row->check_out)->format('H:i') : '—' }}</td>
                    <td><span class="status {{ $rowStatus === 'permission' ? 'permission' : ($rowStatus === 'late' ? 'late' : '') }}">{{ $rowStatus === 'permission' ? 'Izin' : ($rowStatus === 'late' ? 'Terlambat' : 'Datang tepat waktu') }}</span></td>
                </tr>
            @endforeach
        </tbody></table></div>
    @else
        <div class="empty">Tidak ada catatan yang cocok dengan filter ini.</div>
    @endif
</main>
<script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
