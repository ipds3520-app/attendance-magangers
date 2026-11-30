@extends('intern.layouts.app')

@section('title', 'Riwayat Presensi | Attendance Magangers')
@section('page_heading', 'Riwayat Presensi')
@section('page_description', 'Lihat catatan kehadiranmu selama mengikuti program magang.')

@section('content')
<style>
    .history-wrap{display:flex;flex-direction:column;gap:16px}
    .history-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
    .history-stat{padding:17px;background:#fff;border:1px solid #F1F0ED;border-radius:16px;box-shadow:0 5px 24px rgba(15,23,42,.035)}
    .history-stat-label{font-size:11px;color:#64748B;margin-bottom:8px}
    .history-stat-value{font-size:24px;font-weight:800;color:#1E293B}
    .history-panel{background:#fff;border:1px solid #F1F0ED;border-radius:19px;box-shadow:0 5px 24px rgba(15,23,42,.035);overflow:hidden}
    .history-panel-head{padding:20px 22px;border-bottom:1px solid #F1F5F9}
    .history-panel-head h2{font-size:15px;font-weight:800}
    .history-panel-head p{font-size:11px;color:#64748B;margin-top:5px}
    .history-table-wrap{overflow-x:auto}
    .history-table{width:100%;border-collapse:collapse;text-align:left;min-width:620px}
    .history-table th{padding:12px 22px;background:#FFFAF5;color:#64748B;font-size:10px;font-weight:750;white-space:nowrap}
    .history-table td{padding:15px 22px;border-top:1px solid #F1F5F9;font-size:12px;vertical-align:middle}
    .history-date{font-weight:750;color:#1E293B}
    .history-schedule{display:block;color:#64748B;font-size:10px;margin-top:4px}
    .history-time{font-variant-numeric:tabular-nums;font-weight:700;color:#334155}
    .history-status{display:inline-flex;padding:6px 9px;border-radius:20px;font-size:10px;font-weight:750;white-space:nowrap}
    .history-status.present{background:#DCFCE7;color:#166534}
    .history-status.late{background:#FEF3C7;color:#92400E}
    .history-status.other{background:#F1F5F9;color:#475569}
    .history-status.permission{background:#DBEAFE;color:#1D4ED8}
    .history-note{display:block;color:#64748B;font-size:10px;margin-top:5px;max-width:220px}
    .history-empty{padding:42px 20px;text-align:center}
    .history-empty-icon{width:48px;height:48px;display:grid;place-items:center;margin:0 auto 12px;border-radius:15px;background:#FFF7ED;color:#EA580C;font-size:22px}
    .history-empty h3{font-size:14px;margin-bottom:6px}
    .history-empty p{font-size:11px;color:#64748B;line-height:1.6}
    .history-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 22px;border-top:1px solid #F1F5F9;color:#64748B;font-size:11px}
    .history-pagination a{padding:8px 11px;border:1px solid #E8EDF3;border-radius:9px;color:#475569;text-decoration:none;font-weight:700}
    .history-pagination a:hover{background:#FFF7ED;border-color:#FED7AA;color:#C2410C}
    .history-pagination a.disabled{opacity:.45;pointer-events:none}
    .history-stats>*{animation:pageEnter .5s both;transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease}
    .history-stats>*:nth-child(2){animation-delay:.07s}.history-stats>*:nth-child(3){animation-delay:.14s}
    .history-stats>*:hover,.history-panel:hover{transform:translateY(-2px);border-color:#FED7AA;box-shadow:0 13px 32px rgba(15,23,42,.07)}
    .history-panel{animation:pageEnter .58s .16s both;transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease}
    .history-table tbody tr{transition:background .18s ease}.history-table tbody tr:hover{background:#FFFAF5}
    .history-status{transition:transform .18s ease}.history-table tr:hover .history-status{transform:scale(1.04)}
    @media(max-width:760px){.history-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:560px){.history-stats{gap:8px}.history-stat{padding:13px 11px;border-radius:13px}.history-stat-label{font-size:9px;line-height:1.5}.history-stat-value{font-size:20px}.history-panel-head{padding:17px}.history-pagination{padding:12px 15px}}
</style>

<div class="history-wrap">
    <section class="history-stats" aria-label="Ringkasan status presensi">
        <div class="history-stat"><p class="history-stat-label">Datang tepat waktu</p><p class="history-stat-value">{{ $onTimeAttendance }}</p></div>
        <div class="history-stat"><p class="history-stat-label">Pulang tepat waktu</p><p class="history-stat-value">{{ $onTimeDeparture }}</p></div>
        <div class="history-stat"><p class="history-stat-label">Izin disetujui</p><p class="history-stat-value">{{ $approvedLeaveRequests->count() }}</p></div>
        <div class="history-stat"><p class="history-stat-label">Terlambat</p><p class="history-stat-value">{{ $lateAttendance }}</p></div>
    </section>

    <section class="history-panel" aria-labelledby="history-title">
        <div class="history-panel-head">
            <h2 id="history-title">Riwayat presensi</h2>
            <p>Menampilkan presensi milik {{ $intern->name }}.</p>
        </div>

        @if ($attendances->isNotEmpty())
            <div class="history-table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jadwal</th>
                            <th>Presensi masuk</th>
                            <th>Presensi pulang</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $attendance)
                            @php
                                $status = strtolower((string) $attendance->status);
                                $statusLabel = $status === 'late' ? 'Terlambat' : 'Datang tepat waktu';
                                $date = $attendance->schedule?->schedule_date
                                    ?? $attendance->check_in_at;
                            @endphp
                            <tr>
                                <td>
                                    <span class="history-date">{{ $date?->locale('id')->translatedFormat('d F Y') ?? 'Tanggal tidak tersedia' }}</span>
                                    <span class="history-schedule">{{ $date?->locale('id')->translatedFormat('l') }}</span>
                                </td>
                                <td>{{ $attendance->schedule?->schedule_name ?? 'Jadwal presensi' }}</td>
                                <td class="history-time">{{ $attendance->check_in_at?->format('H:i') ?? '—' }}</td>
                                <td class="history-time">{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td>
                                <td>
                                    <span class="history-status {{ $status === 'late' ? 'late' : 'present' }}">{{ $statusLabel }}</span>
                                    @if ($attendance->check_out_at && $attendance->check_out_at->format('H:i') >= '15:00')
                                        <span class="history-status present">Pulang tepat waktu</span>
                                    @endif
                                    @if ($attendance->notes)
                                        <span class="history-note">{{ $attendance->notes }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($attendances->hasPages())
                <nav class="history-pagination" aria-label="Navigasi halaman riwayat">
                    <span>Halaman {{ $attendances->currentPage() }} dari {{ $attendances->lastPage() }}</span>
                    <div style="display:flex;gap:8px">
                        <a class="{{ $attendances->onFirstPage() ? 'disabled' : '' }}" href="{{ $attendances->previousPageUrl() ?? '#' }}" rel="prev">Sebelumnya</a>
                        <a class="{{ $attendances->hasMorePages() ? '' : 'disabled' }}" href="{{ $attendances->nextPageUrl() ?? '#' }}" rel="next">Berikutnya</a>
                    </div>
                </nav>
            @endif
            @if ($approvedLeaveRequests->isNotEmpty())
                <div class="history-panel-head"><h2>Izin disetujui</h2><p>Daftar izin atau sakit yang telah disetujui admin.</p></div>
                <div class="history-table-wrap"><table class="history-table"><thead><tr><th>Periode</th><th>Jenis</th><th>Alasan</th><th>Status</th></tr></thead><tbody>
                    @foreach ($approvedLeaveRequests as $leaveRequest)
                        <tr><td class="history-date">{{ $leaveRequest->start_date?->locale('id')->translatedFormat('d M Y') }}{{ $leaveRequest->end_date && !$leaveRequest->start_date?->isSameDay($leaveRequest->end_date) ? ' – '.$leaveRequest->end_date->locale('id')->translatedFormat('d M Y') : '' }}</td><td>{{ $leaveRequest->request_type === 'sick' ? 'Sakit' : 'Izin' }}</td><td>{{ $leaveRequest->reason }}</td><td><span class="history-status permission">Izin</span></td></tr>
                    @endforeach
                </tbody></table></div>
            @endif
        @else
            <div class="history-empty">
                <div class="history-empty-icon" aria-hidden="true">◷</div>
                <h3>Belum ada riwayat presensi</h3>
                <p>Catatan akan muncul di sini setelah kamu melakukan presensi masuk pada jadwal magang.</p>
            </div>
            @if ($approvedLeaveRequests->isNotEmpty())
                <div class="history-panel-head"><h2>Izin disetujui</h2><p>Daftar izin atau sakit yang telah disetujui admin.</p></div>
                <div class="history-table-wrap"><table class="history-table"><thead><tr><th>Periode</th><th>Jenis</th><th>Alasan</th><th>Status</th></tr></thead><tbody>
                    @foreach ($approvedLeaveRequests as $leaveRequest)
                        <tr><td class="history-date">{{ $leaveRequest->start_date?->locale('id')->translatedFormat('d M Y') }}{{ $leaveRequest->end_date && !$leaveRequest->start_date?->isSameDay($leaveRequest->end_date) ? ' – '.$leaveRequest->end_date->locale('id')->translatedFormat('d M Y') : '' }}</td><td>{{ $leaveRequest->request_type === 'sick' ? 'Sakit' : 'Izin' }}</td><td>{{ $leaveRequest->reason }}</td><td><span class="history-status permission">Izin</span></td></tr>
                    @endforeach
                </tbody></table></div>
            @endif
        @endif
    </section>
</div>
@endsection
