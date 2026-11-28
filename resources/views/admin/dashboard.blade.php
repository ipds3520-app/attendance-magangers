<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Peserta | Attendance Magangers</title>
    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('attendance-magangers-theme');
                document.documentElement.dataset.theme = savedTheme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>
    <style>
        :root{--orange:#F97316;--orange-dark:#C2410C;--cream:#FFFAF5;--dark:#1E293B;--muted:#64748B;--border:#E8EDF3}*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--dark);font-family:Segoe UI,Arial,sans-serif}.topbar{position:sticky;top:0;z-index:2;background:rgba(255,255,255,.95);border-bottom:1px solid var(--border);backdrop-filter:blur(12px)}.topbar-inner{width:min(1120px,calc(100% - 36px));min-height:68px;margin:auto;display:flex;align-items:center;justify-content:space-between;gap:18px}.brand{font-size:14px;font-weight:850}.brand span{color:var(--orange-dark)}.admin-actions{display:flex;align-items:center;gap:12px}.admin-name{font-size:12px;color:var(--muted)}.logout{padding:9px 12px;background:#fff;border:1px solid var(--border);border-radius:9px;color:#475569;font-size:11px;font-weight:750;cursor:pointer}.page{width:min(1120px,calc(100% - 36px));margin:0 auto;padding:30px 0 60px}.heading{margin-bottom:22px}.heading h1{margin:0;font-size:clamp(23px,3vw,30px);letter-spacing:-.5px}.heading p{margin:7px 0 0;color:var(--muted);font-size:12px}.metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:18px}.metric,.panel{background:#fff;border:1px solid #F1F0ED;border-radius:16px;box-shadow:0 6px 22px rgba(15,23,42,.035)}.metric{padding:17px}.metric-label{font-size:10px;color:var(--muted)}.metric-value{margin-top:9px;font-size:25px;font-weight:850}.metric-hint{margin-top:4px;font-size:10px;color:#94A3B8}.metric.orange .metric-value{color:var(--orange-dark)}.metric.green .metric-value{color:#15803D}.metric.amber .metric-value{color:#B45309}.schedule-note{padding:12px 14px;margin-bottom:14px;background:#FFF7ED;border:1px solid #FED7AA;border-radius:12px;color:#9A3412;font-size:11px}.panel{overflow:hidden}.panel-head{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:18px 20px;border-bottom:1px solid #F1F5F9}.panel-head h2{margin:0;font-size:15px}.panel-head p{margin:5px 0 0;color:var(--muted);font-size:10px}.filters{display:flex;flex-wrap:wrap;align-items:end;gap:9px;padding:14px 20px;background:#FFFEFC;border-bottom:1px solid #F1F5F9}.filter-field label{display:block;margin-bottom:5px;color:var(--muted);font-size:9px;font-weight:700}.filter-field input,.filter-field select{min-height:36px;padding:8px 10px;border:1px solid var(--border);border-radius:8px;background:#fff;color:#334155;font:inherit;font-size:11px}.filter-field input[type=date]{min-width:145px}.filter-field input[type=search]{min-width:180px}.filter-btn,.reset-btn{min-height:36px;padding:0 13px;border:0;border-radius:8px;background:var(--orange);color:#fff;text-decoration:none;font-size:11px;font-weight:750;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}.reset-btn{background:#F1F5F9;color:#475569}.table-wrap{overflow-x:auto}.table{width:100%;border-collapse:collapse;text-align:left;min-width:760px}.table th{padding:11px 16px;background:#FFFAF5;color:var(--muted);font-size:9px;font-weight:800;white-space:nowrap}.table td{padding:13px 16px;border-top:1px solid #F1F5F9;font-size:11px;vertical-align:middle}.person-name{font-weight:750}.person-email{display:block;margin-top:4px;color:var(--muted);font-size:10px}.period{color:#475569;line-height:1.6}.time{font-variant-numeric:tabular-nums;font-weight:700}.badge{display:inline-flex;padding:6px 9px;border-radius:20px;background:#DCFCE7;color:#166534;font-size:9px;font-weight:800;white-space:nowrap}.badge.late{background:#FEF3C7;color:#92400E}.badge.pending{background:#F1F5F9;color:#64748B}.empty{padding:36px 20px;text-align:center;color:var(--muted);font-size:11px}.pagination{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:13px 18px;border-top:1px solid #F1F5F9;color:var(--muted);font-size:10px}.pagination-actions{display:flex;gap:7px}.pagination a{padding:8px 10px;border:1px solid var(--border);border-radius:8px;color:#475569;text-decoration:none;font-weight:700}.pagination a.disabled{opacity:.45;pointer-events:none}.footer{padding:22px 0;text-align:center;color:#94A3B8;font-size:10px}@media(max-width:760px){.metrics{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.metric{padding:14px}.metric-value{font-size:22px}.panel-head{align-items:flex-start;flex-direction:column;padding:16px}.filters{padding:13px 16px}.filter-field input[type=search]{min-width:150px}}@media(max-width:480px){.topbar-inner,.page{width:calc(100% - 26px)}.topbar-inner{min-height:60px}.admin-name{display:none}.page{padding-top:23px}.metric{padding:12px 10px}.metric-label{font-size:9px}.metric-value{font-size:20px}.metric-hint{font-size:9px}}
        .review-section{margin:0 0 18px;padding:18px;background:#fff;border:1px solid #F1F0ED;border-radius:16px;box-shadow:0 6px 22px rgba(15,23,42,.035)}.review-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px}.review-heading h2{margin:0;font-size:15px}.review-heading p{margin:5px 0 0;color:var(--muted);font-size:10px}.review-total{display:inline-flex;min-width:28px;height:28px;padding:0 8px;align-items:center;justify-content:center;border-radius:20px;background:#FFF7ED;color:#C2410C;font-size:11px;font-weight:800}.review-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.review-panel{min-width:0;padding:15px;border:1px solid #F1F5F9;border-radius:13px;background:#FFFEFC}.review-panel-head{display:flex;justify-content:space-between;gap:8px;margin-bottom:11px}.review-panel-head h3{margin:0;font-size:12px}.review-panel-head span{color:var(--muted);font-size:9px}.review-list{display:flex;flex-direction:column;gap:9px}.review-item{padding:12px;background:#fff;border:1px solid var(--border);border-radius:11px}.review-item-top{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}.review-item-name{font-size:11px;font-weight:800}.review-item-type{color:#C2410C;font-size:9px;font-weight:750}.review-meta{margin-top:5px;color:var(--muted);font-size:9px;line-height:1.55}.review-reason{margin-top:8px;color:#334155;font-size:10px;line-height:1.6;overflow-wrap:anywhere}.review-notes{width:100%;min-height:50px;margin:9px 0 7px;padding:8px;border:1px solid var(--border);border-radius:8px;font:inherit;font-size:10px;resize:vertical}.review-buttons{display:flex;gap:7px}.review-buttons button{padding:7px 10px;border:0;border-radius:7px;color:#fff;font-size:9px;font-weight:800;cursor:pointer}.review-approve{background:#16A34A}.review-reject{background:#DC2626}.review-empty{padding:19px 10px;text-align:center;color:#94A3B8;font-size:10px;background:#fff;border:1px dashed var(--border);border-radius:9px}.review-alert{margin:0 0 14px;padding:11px 13px;border-radius:10px;font-size:11px}.review-alert.success{background:#F0FDF4;color:#166534;border:1px solid #BBF7D0}.review-alert.error{background:#FEF2F2;color:#991B1B;border:1px solid #FECACA}@media(max-width:760px){.review-grid{grid-template-columns:1fr}.review-section{padding:14px}}
    </style>
    <link rel="stylesheet" href="/css/theme.css">
    <script src="/js/theme.js" defer></script>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">ATTENDANCE <span>MAGANGERS</span></div>
            <div class="admin-actions">
                <span class="admin-name">{{ auth('web')->user()->name }}</span>
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Aktifkan tema gelap" title="Aktifkan tema gelap"><span class="theme-toggle-icon" aria-hidden="true">&#9790;</span><span class="theme-toggle-label">Gelap</span></button>
                <form action="{{ route('admin.logout') }}" method="POST">@csrf<button class="logout" type="submit">Keluar</button></form>
            </div>
        </div>
    </header>

    <main class="page">
        <section class="heading">
            <h1>Monitoring peserta</h1>
            <p>Ringkasan kehadiran pada {{ \Illuminate\Support\Carbon::parse($selectedDate)->locale('id')->translatedFormat('l, d F Y') }}.</p>
        </section>

        @if (!$schedule)
            <div class="schedule-note">Belum ada jadwal absensi aktif pada tanggal ini. Peserta yang memenuhi periode magang ditampilkan sebagai belum check-in.</div>
        @endif

        <section class="metrics" aria-label="Ringkasan kehadiran">
            <article class="metric orange"><p class="metric-label">Peserta aktif</p><p class="metric-value">{{ $activeInternCount }}</p><p class="metric-hint">Pada tanggal yang dipilih</p></article>
            <article class="metric green"><p class="metric-label">Hadir</p><p class="metric-value">{{ $presentCount }}</p><p class="metric-hint">Check-in tepat waktu</p></article>
            <article class="metric amber"><p class="metric-label">Terlambat</p><p class="metric-value">{{ $lateCount }}</p><p class="metric-hint">Check-in melewati toleransi</p></article>
            <article class="metric"><p class="metric-label">Belum check-in</p><p class="metric-value">{{ $pendingCount }}</p><p class="metric-hint">Peserta aktif tanpa presensi</p></article>
        </section>

        @if (session('review_success'))
            <div class="review-alert success">{{ session('review_success') }}</div>
        @endif
        @if (session('review_error'))
            <div class="review-alert error">{{ session('review_error') }}</div>
        @endif

        <section class="review-section" aria-labelledby="review-title">
            <div class="review-heading">
                <div><h2 id="review-title">Perlu Ditinjau</h2><p>Periksa dan proses pengajuan dari peserta magang.</p></div>
                <span class="review-total" title="Total item pending">{{ $pendingRequestCount + $pendingCorrectionCount }}</span>
            </div>

            <div class="review-grid">
                <section class="review-panel" aria-labelledby="leave-review-title">
                    <div class="review-panel-head"><h3 id="leave-review-title">Pengajuan izin</h3><span>{{ $pendingRequestCount }} pending &middot; terbaru {{ $pendingRequests->count() }}</span></div>
                    @if ($pendingRequests->isNotEmpty())
                        <div class="review-list">
                            @foreach ($pendingRequests as $leaveRequest)
                                @php
                                    $requestTypeLabel = match (strtolower((string) $leaveRequest->request_type)) {
                                        'sick', 'sakit' => 'Sakit',
                                        'permission', 'izin', 'leave' => 'Izin',
                                        default => ucfirst(str_replace('_', ' ', (string) $leaveRequest->request_type)),
                                    };
                                @endphp
                                <article class="review-item">
                                    <div class="review-item-top">
                                        <div><p class="review-item-name">{{ $leaveRequest->applicant?->internAccount?->name ?? 'Peserta magang' }}</p><p class="review-meta">{{ $requestTypeLabel }} &middot; {{ $leaveRequest->start_date?->format('d/m/Y') ?? '-' }} s.d. {{ $leaveRequest->end_date?->format('d/m/Y') ?? '-' }}</p></div>
                                        <span class="review-item-type">Menunggu</span>
                                    </div>
                                    <p class="review-reason">{{ $leaveRequest->reason ?: 'Tidak ada keterangan.' }}</p>
                                    <form action="{{ route('admin.attendance-requests.review', $leaveRequest) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <textarea class="review-notes" name="admin_notes" maxlength="2000" placeholder="Catatan admin (opsional)"></textarea>
                                        <div class="review-buttons"><button class="review-approve" name="decision" value="approved" type="submit">Setujui</button><button class="review-reject" name="decision" value="rejected" type="submit">Tolak</button></div>
                                    </form>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="review-empty">Tidak ada pengajuan izin yang menunggu.</div>
                    @endif
                </section>

                <section class="review-panel" aria-labelledby="correction-review-title">
                    <div class="review-panel-head"><h3 id="correction-review-title">Koreksi presensi</h3><span>{{ $pendingCorrectionCount }} pending &middot; terbaru {{ $pendingCorrections->count() }}</span></div>
                    @if ($pendingCorrections->isNotEmpty())
                        <div class="review-list">
                            @foreach ($pendingCorrections as $correction)
                                @php
                                    $correctionAttendance = $correction->attendance;
                                    $correctionIntern = $correctionAttendance?->applicant?->internAccount;
                                    $correctionDate = $correctionAttendance?->schedule?->schedule_date ?? $correctionAttendance?->check_in_at;
                                @endphp
                                <article class="review-item">
                                    <div class="review-item-top">
                                        <div><p class="review-item-name">{{ $correctionIntern?->name ?? 'Peserta magang' }}</p><p class="review-meta">{{ $correctionDate?->format('d/m/Y') ?? 'Tanggal presensi tidak tersedia' }}</p></div>
                                        <span class="review-item-type">Menunggu</span>
                                    </div>
                                    <p class="review-reason">{{ $correction->reason ?: 'Tidak ada keterangan.' }}</p>
                                    <p class="review-meta">Diminta: Masuk {{ $correction->requested_check_in?->format('H:i') ?? '-' }} &middot; Pulang {{ $correction->requested_check_out?->format('H:i') ?? '-' }}</p>
                                    <form action="{{ route('admin.attendance-corrections.review', $correction) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <textarea class="review-notes" name="admin_notes" maxlength="2000" placeholder="Catatan admin (opsional)"></textarea>
                                        <div class="review-buttons"><button class="review-approve" name="decision" value="approved" type="submit">Setujui</button><button class="review-reject" name="decision" value="rejected" type="submit">Tolak</button></div>
                                    </form>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="review-empty">Tidak ada koreksi presensi yang menunggu.</div>
                    @endif
                </section>
            </div>
        </section>

        <section class="panel" aria-labelledby="attendance-title">
            <div class="panel-head">
                <div><h2 id="attendance-title">Daftar presensi peserta</h2><p>{{ $interns->total() }} peserta cocok dengan filter</p></div>
            </div>
            <form class="filters" method="GET" action="{{ route('admin.dashboard') }}">
                <div class="filter-field"><label for="date">Tanggal</label><input id="date" type="date" name="date" value="{{ $selectedDate }}"></div>
                <div class="filter-field"><label for="status">Status</label><select id="status" name="status"><option value="all" @selected($statusFilter === 'all')>Semua status</option><option value="present" @selected($statusFilter === 'present')>Hadir</option><option value="late" @selected($statusFilter === 'late')>Terlambat</option><option value="pending" @selected($statusFilter === 'pending')>Belum check-in</option></select></div>
                <div class="filter-field"><label for="q">Cari peserta</label><input id="q" type="search" name="q" value="{{ $search }}" placeholder="Nama atau email"></div>
                <button class="filter-btn" type="submit">Terapkan</button>
                <a class="reset-btn" href="{{ route('admin.dashboard') }}">Atur ulang</a>
            </form>

            @if ($interns->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Peserta</th><th>Periode magang</th><th>Check-in</th><th>Check-out</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($interns as $intern)
                                @php
                                    $record = $intern->applicant?->attendances->first();
                                    $internship = $intern->applicant?->internshipRequest;
                                    $recordStatus = strtolower((string) $record?->status);
                                    $badgeClass = match ($recordStatus) {
                                        'present' => '',
                                        'late' => 'late',
                                        default => 'pending',
                                    };
                                    $badgeLabel = match ($recordStatus) {
                                        'present' => 'Hadir',
                                        'late' => 'Terlambat',
                                        default => 'Belum check-in',
                                    };
                                @endphp
                                <tr>
                                    <td><span class="person-name">{{ $intern->name }}</span><span class="person-email">{{ $intern->email }}</span></td>
                                    <td class="period">{{ $internship?->start_date?->format('d/m/Y') ?? '-' }}<br>s.d. {{ $internship?->end_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="time">{{ $record?->check_in_at?->format('H:i') ?? '-' }}</td>
                                    <td class="time">{{ $record?->check_out_at?->format('H:i') ?? '-' }}</td>
                                    <td><span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($interns->hasPages())
                    <nav class="pagination" aria-label="Navigasi halaman peserta">
                        <span>Halaman {{ $interns->currentPage() }} dari {{ $interns->lastPage() }}</span>
                        <div class="pagination-actions">
                            <a class="{{ $interns->onFirstPage() ? 'disabled' : '' }}" href="{{ $interns->previousPageUrl() ?? '#' }}" rel="prev">Sebelumnya</a>
                            <a class="{{ $interns->hasMorePages() ? '' : 'disabled' }}" href="{{ $interns->nextPageUrl() ?? '#' }}" rel="next">Berikutnya</a>
                        </div>
                    </nav>
                @endif
            @else
                <div class="empty">Tidak ada peserta aktif yang cocok dengan filter ini.</div>
            @endif
        </section>

        <footer class="footer">Attendance Magangers &copy; {{ date('Y') }}</footer>
    </main>
</body>
</html>

