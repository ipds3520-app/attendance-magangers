<style>
    .history-wrap{display:flex;flex-direction:column;gap:16px;margin-top:24px;scroll-margin-top:100px}
    .history-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
    .history-stat,.history-panel{background:var(--white,#fff);border:1px solid var(--border,#E8EDF3);border-radius:16px;box-shadow:var(--shadow,0 5px 24px rgba(15,23,42,.035))}
    .history-stat{padding:16px;min-width:0}.history-stat-label{font-size:11px;color:var(--muted,#64748B);margin-bottom:8px}.history-stat-value{font-size:23px;font-weight:800;color:var(--dark,#1E293B)}
    .history-panel{overflow:hidden;border-radius:19px}.history-panel-head{padding:19px 22px;border-bottom:1px solid var(--border,#E8EDF3)}.history-panel-head h2{font-size:15px;font-weight:800}.history-panel-head p{font-size:11px;color:var(--muted,#64748B);margin-top:5px}
    .history-table-wrap{overflow-x:auto}.history-table{width:100%;border-collapse:collapse;text-align:left;min-width:620px}.history-table th{padding:12px 20px;background:var(--orange-soft,#FFF7ED);color:var(--muted,#64748B);font-size:10px;font-weight:750;white-space:nowrap}.history-table td{padding:14px 20px;border-top:1px solid var(--border,#E8EDF3);font-size:12px;vertical-align:middle}.history-date{font-weight:750;color:var(--dark,#1E293B)}.history-day{display:block;color:var(--muted,#64748B);font-size:10px;margin-top:4px}.history-time{font-variant-numeric:tabular-nums;font-weight:700;color:var(--dark,#334155)}
    .history-status{display:inline-flex;margin:2px;padding:6px 9px;border-radius:20px;font-size:10px;font-weight:750;white-space:nowrap}.history-status.present{background:#DCFCE7;color:#166534}.history-status.late{background:#FEF3C7;color:#92400E}.history-status.permission{background:#DBEAFE;color:#1D4ED8}.history-note{display:block;color:var(--muted,#64748B);font-size:10px;margin-top:5px;max-width:220px}.history-empty{padding:35px 18px;text-align:center;color:var(--muted,#64748B);font-size:12px;line-height:1.65}
    .history-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 20px;border-top:1px solid var(--border,#E8EDF3);color:var(--muted,#64748B);font-size:11px}.history-pagination a{padding:8px 11px;border:1px solid var(--border,#E8EDF3);border-radius:9px;color:var(--dark,#475569);text-decoration:none;font-weight:700}.history-pagination a.disabled{opacity:.45;pointer-events:none}
    @media(max-width:760px){.history-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.history-stats{gap:8px}.history-stat{padding:13px 11px}.history-stat-label{font-size:9px;line-height:1.5}.history-stat-value{font-size:20px}.history-panel-head{padding:16px}.history-pagination{padding:12px 14px}}
</style>

<section class="history-wrap" id="attendance-history" aria-labelledby="history-title">
    <div class="history-stats" aria-label="Ringkasan status presensi">
        <article class="history-stat"><p class="history-stat-label">Datang tepat waktu</p><p class="history-stat-value">{{ $onTimeAttendance }}</p></article>
        <article class="history-stat"><p class="history-stat-label">Pulang tepat waktu</p><p class="history-stat-value">{{ $onTimeDeparture }}</p></article>
        <article class="history-stat"><p class="history-stat-label">Izin disetujui</p><p class="history-stat-value">{{ $approvedLeaveRequests->count() }}</p></article>
        <article class="history-stat"><p class="history-stat-label">Terlambat</p><p class="history-stat-value">{{ $lateAttendance }}</p></article>
    </div>

    <section class="history-panel">
        <header class="history-panel-head"><h2 id="history-title">Riwayat presensi</h2><p>Catatan presensi milik {{ $intern->name }}.</p></header>
        @if ($attendances->isNotEmpty())
            <div class="history-table-wrap"><table class="history-table">
                <thead><tr><th>Tanggal</th><th>Jadwal</th><th>Presensi masuk</th><th>Presensi pulang</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($attendances as $attendanceRecord)
                        @php
                            $recordStatus = strtolower((string) $attendanceRecord->status);
                            $recordDate = $attendanceRecord->schedule?->schedule_date ?? $attendanceRecord->check_in_at;
                        @endphp
                        <tr>
                            <td><span class="history-date">{{ $recordDate?->locale('id')->translatedFormat('d F Y') ?? 'Tanggal tidak tersedia' }}</span><span class="history-day">{{ $recordDate?->locale('id')->translatedFormat('l') }}</span></td>
                            <td>{{ $attendanceRecord->schedule?->schedule_name ?? 'Jadwal presensi' }}</td>
                            <td class="history-time">{{ $attendanceRecord->check_in_at?->format('H:i') ?? '—' }}</td>
                            <td class="history-time">{{ $attendanceRecord->check_out_at?->format('H:i') ?? '—' }}</td>
                            <td><span class="history-status {{ $recordStatus === 'late' ? 'late' : 'present' }}">{{ $recordStatus === 'late' ? 'Terlambat' : 'Datang tepat waktu' }}</span>@if ($attendanceRecord->check_out_at && $attendanceRecord->check_out_at->format('H:i') >= '15:00')<span class="history-status present">Pulang tepat waktu</span>@endif @if ($attendanceRecord->notes)<span class="history-note">{{ $attendanceRecord->notes }}</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            @if ($attendances->hasPages())
                <nav class="history-pagination" aria-label="Navigasi halaman riwayat"><span>Halaman {{ $attendances->currentPage() }}</span><div style="display:flex;gap:8px"><a class="{{ $attendances->onFirstPage() ? 'disabled' : '' }}" href="{{ $attendances->previousPageUrl() ? $attendances->previousPageUrl().'#attendance-history' : '#' }}" rel="prev">Sebelumnya</a><a class="{{ $attendances->hasMorePages() ? '' : 'disabled' }}" href="{{ $attendances->nextPageUrl() ? $attendances->nextPageUrl().'#attendance-history' : '#' }}" rel="next">Berikutnya</a></div></nav>
            @endif
        @elseif ($approvedLeaveRequests->isEmpty())
            <div class="history-empty">Belum ada riwayat presensi atau izin.</div>
        @endif

        @if ($approvedLeaveRequests->isNotEmpty())
            <header class="history-panel-head"><h2>Izin disetujui</h2><p>Daftar tanggal izin atau sakit yang disetujui admin.</p></header>
            <div class="history-table-wrap"><table class="history-table"><thead><tr><th>Periode</th><th>Jenis</th><th>Alasan</th><th>Status</th></tr></thead><tbody>
                @foreach ($approvedLeaveRequests as $leaveRequest)
                    <tr><td class="history-date">{{ $leaveRequest->start_date?->locale('id')->translatedFormat('d M Y') }}{{ $leaveRequest->end_date && !$leaveRequest->start_date?->isSameDay($leaveRequest->end_date) ? ' – '.$leaveRequest->end_date->locale('id')->translatedFormat('d M Y') : '' }}</td><td>{{ $leaveRequest->request_type === 'sick' ? 'Sakit' : 'Izin' }}</td><td>{{ $leaveRequest->reason }}</td><td><span class="history-status permission">Izin</span></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
</section>
