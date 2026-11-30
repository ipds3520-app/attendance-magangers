@extends('intern.layouts.app')

@section('title', 'Dashboard | Attendance Magangers')
@section('page_heading', 'Dashboard')
@section('page_description', now()->translatedFormat('l, d F Y'))

@section('content')
<style>
    .dashboard-wrap{display:flex;flex-direction:column;gap:18px}
    .dash-welcome{position:relative;overflow:hidden;background:linear-gradient(125deg,#F97316,#FB923C);color:#fff;padding:25px;border-radius:22px;box-shadow:0 12px 30px rgba(249,115,22,.13)}
    .dash-welcome:after{content:"";position:absolute;width:170px;height:170px;border:28px solid rgba(255,255,255,.12);border-radius:50%;right:-55px;top:-65px}
    .dash-welcome-inner{position:relative;z-index:1}.dash-tag{display:inline-block;padding:6px 10px;background:rgba(255,255,255,.17);border:1px solid rgba(255,255,255,.16);border-radius:30px;font-size:10px;font-weight:750;letter-spacing:.5px;margin-bottom:12px}
    .dash-welcome h2{font-size:clamp(21px,3vw,27px);line-height:1.35;margin-bottom:8px}.dash-welcome p{font-size:12px;color:#FFF7ED;line-height:1.7;max-width:560px}
    .dash-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.dash-stat{background:#fff;border:1px solid #F1F0ED;border-radius:16px;padding:16px;box-shadow:0 5px 24px rgba(15,23,42,.035);min-width:0}.dash-stat-icon{width:35px;height:35px;display:grid;place-items:center;border-radius:11px;font-size:17px;margin-bottom:11px}.dash-stat-icon.orange{background:#FFF7ED}.dash-stat-icon.green{background:#DCFCE7}.dash-stat-icon.yellow{background:#FEF3C7}.dash-stat-value{font-size:20px;font-weight:800;margin-bottom:4px;overflow-wrap:anywhere}.dash-stat-label{color:#64748B;font-size:10px;line-height:1.5}
    .progress-section{display:flex;flex-direction:column;gap:12px}.progress-title{font-size:15px;font-weight:800}.progress-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.progress-card{padding:16px;background:#fff;border:1px solid #F1F0ED;border-radius:16px;box-shadow:0 5px 24px rgba(15,23,42,.035)}.progress-card-label{font-size:10px;color:#64748B;margin-bottom:8px}.progress-card-value{font-size:22px;font-weight:800;color:#1E293B}.progress-card-hint{font-size:10px;color:#94A3B8;margin-top:4px}.latest-card{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:17px 19px;background:#fff;border:1px solid #F1F0ED;border-radius:16px;box-shadow:0 5px 24px rgba(15,23,42,.035)}.latest-label{font-size:10px;color:#64748B;margin-bottom:6px}.latest-date{font-size:13px;font-weight:800}.latest-meta{font-size:10px;color:#64748B;margin-top:5px}.latest-status{display:inline-flex;padding:6px 9px;border-radius:20px;background:#DCFCE7;color:#166534;font-size:10px;font-weight:750;white-space:nowrap}.latest-status.late{background:#FEF3C7;color:#92400E}.latest-empty{color:#64748B;font-size:11px}.latest-link{color:#C2410C;font-size:11px;font-weight:750;text-decoration:none;white-space:nowrap}.latest-link:hover{text-decoration:underline}
    .dash-columns{display:grid;grid-template-columns:1fr;gap:16px;align-items:start}.dash-panel{background:#fff;border:1px solid #F1F0ED;border-radius:19px;padding:20px;box-shadow:0 5px 24px rgba(15,23,42,.035);min-width:0}.dash-panel-head{margin-bottom:17px}.dash-panel-head h3{font-size:15px;font-weight:800}.dash-panel-head p{font-size:11px;color:#64748B;margin-top:5px;line-height:1.6}
    .dash-alert{padding:11px 13px;border-radius:12px;margin-bottom:12px;font-size:12px;line-height:1.6}.dash-alert.success{background:#DCFCE7;color:#166534;border:1px solid #BBF7D0}.dash-alert.error{background:#FEE2E2;color:#991B1B;border:1px solid #FECACA}
    .dash-schedule-status{display:inline-flex;align-items:center;gap:7px;padding:7px 10px;border-radius:30px;background:#DCFCE7;color:#166534;font-size:10px;font-weight:750;margin-bottom:12px}.dash-status-dot{width:7px;height:7px;border-radius:50%;background:#22C55E}.dash-schedule-name{font-size:17px;font-weight:800;margin:0 0 5px}.dash-schedule-date{font-size:11px;color:#64748B;margin-bottom:14px}
    .dash-times{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-bottom:13px}.dash-time-box{background:linear-gradient(145deg,#FFF7ED,#FFEDD5);border:1px solid #FED7AA;padding:14px;border-radius:14px}.dash-time-box small{display:block;color:#9A3412;font-size:10px;font-weight:650;margin-bottom:7px}.dash-time-box strong{display:block;font-size:23px;color:#C2410C;font-weight:800}.dash-time-box span{font-size:10px;color:#9A3412;margin-top:3px;display:block}
    .dash-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:16px}.dash-chip{padding:10px;background:#F8FAFC;border:1px solid #E8EDF3;border-radius:11px;color:#475569;font-size:10px;line-height:1.55}.dash-chip strong{display:block;color:#1E293B;margin-top:3px}.dash-divider{border:0;border-top:1px solid #E8EDF3;margin:16px 0}
    .dash-attendance-state{display:flex;gap:10px;align-items:flex-start;padding:12px;background:#F8FAFC;border:1px solid #E8EDF3;border-radius:13px;margin-bottom:12px}.dash-attendance-state.success{background:#F0FDF4;border-color:#DCFCE7}.dash-state-icon{width:34px;height:34px;border-radius:10px;background:#FFF7ED;color:#EA580C;display:grid;place-items:center;flex-shrink:0;font-weight:800}.dash-attendance-state.success .dash-state-icon{background:#DCFCE7;color:#15803D}.dash-attendance-state strong{font-size:12px;display:block;margin-bottom:4px}.dash-attendance-state p{font-size:11px;color:#64748B;line-height:1.65}
    .dash-check-btn{width:190px;height:190px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;margin:8px auto 12px;border:8px solid #FFEDD5;border-radius:50%;padding:18px;background:linear-gradient(145deg,#F97316,#C2410C);color:#fff;text-align:center;cursor:pointer;box-shadow:0 12px 28px rgba(194,65,12,.23),inset 0 0 0 1px rgba(255,255,255,.25);transition:transform .22s,box-shadow .22s}.dash-check-btn:hover{transform:translateY(-3px) scale(1.02);box-shadow:0 16px 32px rgba(194,65,12,.28)}.dash-check-btn:active{transform:scale(.98)}.dash-check-btn:disabled{opacity:.72;cursor:not-allowed;transform:none}.dash-check-btn strong{font-size:15px}.dash-check-btn small{font-size:10px;line-height:1.45;color:rgba(255,255,255,.82)}.dash-check-icon{width:43px;height:43px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.45);border-radius:50%;background:rgba(255,255,255,.16);font-size:21px}.dash-checkout-btn{background:linear-gradient(145deg,#22C55E,#15803D);border-color:#DCFCE7;box-shadow:0 12px 28px rgba(22,163,74,.2),inset 0 0 0 1px rgba(255,255,255,.25)}.dash-gps-message{min-height:18px;text-align:center;font-size:11px;color:#64748B;line-height:1.65;margin-top:10px}.dash-no-schedule{margin-top:18px}.dash-shortcut-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-top:14px}.dash-shortcut-grid .dash-shortcut{margin:0}
    .dash-completed{padding:14px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:13px;color:#166534}.dash-completed strong{font-size:12px;display:block;margin-bottom:5px}.dash-completed p{font-size:11px;line-height:1.75}.dash-no-schedule{padding:22px 14px;text-align:center;background:#FFFAF5;border:1px dashed #FED7AA;border-radius:14px}.dash-no-schedule-icon{font-size:30px;margin-bottom:9px}.dash-no-schedule strong{display:block;font-size:13px;margin-bottom:6px}.dash-no-schedule p{color:#64748B;font-size:11px;line-height:1.65}
    .dash-profile-list{display:flex;flex-direction:column}.dash-profile-item{padding:12px 0;border-bottom:1px solid #F1F5F9}.dash-profile-item:last-child{border-bottom:0}.dash-profile-item small{display:block;color:#64748B;font-size:10px;margin-bottom:4px}.dash-profile-item strong{display:block;font-size:12px;overflow-wrap:anywhere}.dash-profile-active{color:#15803D!important}
    .dash-shortcuts{display:grid;gap:9px;margin-top:14px}.dash-shortcut{display:flex;align-items:center;gap:10px;padding:11px;border:1px solid #E8EDF3;background:#F8FAFC;border-radius:12px;text-decoration:none;color:#334155;transition:.2s}.dash-shortcut:hover{border-color:#FED7AA;background:#FFF7ED}.dash-shortcut-icon{width:34px;height:34px;display:grid;place-items:center;background:#FFF7ED;border-radius:10px;font-size:16px;flex-shrink:0}.dash-shortcut strong{display:block;font-size:11px}.dash-shortcut small{display:block;font-size:10px;color:#64748B;margin-top:3px}
    @media(max-width:760px){.dashboard-wrap{gap:15px}.dash-welcome{padding:21px 18px;border-radius:18px}.dash-welcome:after{width:130px;height:130px;right:-45px;top:-48px;border-width:22px}.dash-tag{font-size:9px;margin-bottom:10px}.dash-welcome h2{font-size:21px}.dash-welcome p{font-size:12px}.dash-stats{gap:8px}.dash-stat{padding:12px 9px;border-radius:13px}.dash-stat-icon{width:31px;height:31px;font-size:15px;border-radius:9px;margin-bottom:9px}.dash-stat-value{font-size:17px}.dash-stat-label{font-size:9px}.progress-grid{gap:8px}.progress-card{padding:12px 10px}.progress-card-value{font-size:19px}.latest-card{padding:14px;align-items:flex-start}.dash-columns{grid-template-columns:1fr;gap:13px}.dash-panel{padding:17px 14px;border-radius:16px}.dash-times{gap:8px}.dash-time-box{padding:13px 10px}.dash-time-box strong{font-size:21px}.dash-details{gap:7px}}
    @media(max-width:360px){.dash-stat{padding:10px 7px}.dash-stat-value{font-size:15px}.dash-stat-label{font-size:8px}.dash-panel{padding:15px 11px}.dash-details{grid-template-columns:1fr}}
    @media(max-width:520px){.progress-grid{grid-template-columns:1fr}.progress-card{padding:14px}.dash-shortcut-grid{grid-template-columns:1fr}.latest-card{flex-wrap:wrap}.latest-link{margin-left:auto}}
    .dash-welcome{animation:pageEnter .65s .08s cubic-bezier(.2,.75,.25,1) both}
    .dash-stat,.progress-card,.latest-card,.dash-panel{animation:pageEnter .55s both;transition:transform .24s ease,box-shadow .24s ease,border-color .24s ease}
    .dash-stat:nth-child(1){animation-delay:.12s}.dash-stat:nth-child(2){animation-delay:.19s}.dash-stat:nth-child(3){animation-delay:.26s}
    .progress-card:nth-child(1){animation-delay:.14s}.progress-card:nth-child(2){animation-delay:.21s}.progress-card:nth-child(3){animation-delay:.28s}.latest-card{animation-delay:.32s}
    .dash-stat:hover,.progress-card:hover,.latest-card:hover,.dash-panel:hover{transform:translateY(-3px);box-shadow:0 13px 32px rgba(15,23,42,.075);border-color:#FED7AA}
    .dash-shortcut{transition:transform .2s ease,border-color .2s ease,background .2s ease,box-shadow .2s ease}.dash-shortcut:hover{transform:translateX(3px);box-shadow:0 7px 16px rgba(194,65,12,.06)}
</style>

<div class="dashboard-wrap">
    <section class="dash-welcome">
        <div class="dash-welcome-inner">
            <span class="dash-tag">ATTENDANCE MAGANGERS</span>
            <h2>Halo, {{ $intern->name }}!</h2>
            <p>Selamat datang di sistem presensi magang. Pantau jadwal dan kehadiranmu dengan mudah melalui dashboard ini.</p>
        </div>
    </section>


    <section class="dash-stats" aria-label="Ringkasan presensi hari ini">
        <div class="dash-stat"><h3 class="dash-stat-value">{{ $attendance?->status === 'late' ? 'Terlambat' : ($attendance ? 'Datang tepat waktu' : ($schedule ? 'Belum Presensi' : '-')) }}</h3><p class="dash-stat-label">Status Hari Ini</p></div>
        <div class="dash-stat"><h3 class="dash-stat-value">{{ $attendance?->check_in_at ? $attendance->check_in_at->format('H:i') : '--:--' }}</h3><p class="dash-stat-label">Presensi Masuk</p></div>
        <div class="dash-stat"><h3 class="dash-stat-value">{{ $attendance?->check_out_at ? $attendance->check_out_at->format('H:i') : '--:--' }}</h3><p class="dash-stat-label">Presensi Pulang</p></div>
    </section>

    <section class="progress-section" aria-labelledby="progress-title">
        <h3 id="progress-title" class="progress-title">Progres Magang</h3>
        <div class="progress-grid">
            <article class="progress-card">
                <p class="progress-card-label">Sisa masa magang</p>
                <p class="progress-card-value">{{ $daysRemaining ?? '-' }}{{ $daysRemaining !== null ? ' hari' : '' }}</p>
                <p class="progress-card-hint">
                    @if ($internshipRequest?->end_date)
                        Berakhir {{ $internshipRequest->end_date->locale('id')->translatedFormat('d F Y') }}
                    @else
                        Periode belum tersedia
                    @endif
                </p>
            </article>
            <article class="progress-card">
                <p class="progress-card-label">Datang tepat waktu</p>
                <p class="progress-card-value">{{ $onTimeAttendance }} kali</p>
                <p class="progress-card-hint">Total presensi masuk tepat waktu</p>
            </article>
            <article class="progress-card">
                <p class="progress-card-label">Terlambat</p>
                <p class="progress-card-value">{{ $lateAttendance }} kali</p>
                <p class="progress-card-hint">Total presensi berstatus terlambat</p>
            </article>
        </div>

        <div class="latest-card">
            <div>
                <p class="latest-label">Presensi terbaru</p>
                @if ($latestAttendance)
                    @php
                        $latestDate = $latestAttendance->schedule?->schedule_date ?? $latestAttendance->check_in_at;
                        $latestStatus = strtolower((string) $latestAttendance->status);
                    @endphp
                    <p class="latest-date">{{ $latestDate?->locale('id')->translatedFormat('l, d F Y') ?? 'Tanggal tidak tersedia' }}</p>
                    <p class="latest-meta">Masuk {{ $latestAttendance->check_in_at?->format('H:i') ?? '-' }} WIB
                        @if ($latestAttendance->check_out_at)
                            &middot; Pulang {{ $latestAttendance->check_out_at->format('H:i') }} WIB
                        @endif
                    </p>
                @else
                    <p class="latest-empty">Kamu belum memiliki catatan presensi.</p>
                @endif
            </div>
            @if ($latestAttendance)
                <span class="latest-status {{ $latestStatus === 'late' ? 'late' : '' }}">{{ $latestStatus === 'late' ? 'Terlambat' : 'Datang tepat waktu' }}</span>
            @endif
            <a class="latest-link" href="{{ route('intern.schedule') }}#attendance-history">Lihat riwayat</a>
        </div>
    </section>


    <section class="dash-panel" aria-labelledby="quick-attendance-title">
        <div class="dash-panel-head"><h3 id="quick-attendance-title">Presensi hari ini</h3><p>Tekan tombol untuk mencatat presensi dengan lokasi GPS.</p></div>
        @if (session('success'))<div class="dash-alert success">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="dash-alert error">{{ session('error') }}</div>@endif
        @if ($permissionToday)
            <div class="dash-attendance-state"><div><strong>Presensi dinonaktifkan hari ini</strong><p>Pengajuan izinmu untuk hari ini {{ $permissionToday->status === 'approved' ? 'sudah disetujui' : 'sedang menunggu persetujuan' }}.</p></div></div>
            <button class="dash-check-btn" type="button" disabled><strong>Hari izin</strong><small>Presensi masuk dan pulang dinonaktifkan</small></button>
        @elseif ($schedule && $attendance?->check_out_at)
            <div class="dash-completed"><strong>Presensi hari ini sudah lengkap</strong><p>Masuk {{ $attendance->check_in_at?->format('H:i') ?? '—' }} WIB &middot; Pulang {{ $attendance->check_out_at->format('H:i') }} WIB</p></div>
        @elseif ($schedule && $isCheckoutTime && $attendance?->check_in_at)
            <form id="dashboardAttendanceForm" action="{{ route('intern.attendance.checkout') }}" method="POST">@csrf<input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy"><button class="dash-check-btn dash-checkout-btn" type="button" onclick="getAttendanceLocation()"><span class="dash-check-icon">&#x2191;</span><strong>Presensi pulang</strong><small>Presensi masuk tercatat {{ $attendance->check_in_at->format('H:i') }} WIB</small></button></form>
        @elseif ($schedule && $isCheckoutTime)
            <button class="dash-check-btn" type="button" disabled><strong>Presensi masuk ditutup</strong><small>Presensi pulang tersedia setelah presensi masuk</small></button>
        @elseif ($schedule && $attendance?->check_in_at)
            <button class="dash-check-btn" type="button" disabled><span class="dash-check-icon">&#x2713;</span><strong>Presensi masuk tercatat</strong><small>{{ $attendance->check_in_at->format('H:i') }} WIB &middot; tombol pulang aktif pukul 15.00</small></button>
        @elseif ($schedule)
            <form id="dashboardAttendanceForm" action="{{ route('intern.attendance.checkin') }}" method="POST">@csrf<input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy"><button class="dash-check-btn" type="button" onclick="getAttendanceLocation()"><span class="dash-check-icon">&#x2713;</span><strong>Presensi masuk</strong><small>Pastikan GPS aktif dan berada di lokasi magang</small></button></form>
        @else
            <div class="dash-no-schedule"><strong>Jadwal presensi belum tersedia</strong><p>Silakan hubungi admin jika jadwal hari ini belum muncul.</p></div>
        @endif
        <p id="dashboardGpsMessage" class="dash-gps-message" aria-live="polite"></p>
        <div class="dash-shortcut-grid">
            <a class="dash-shortcut" href="{{ route('intern.schedule') }}"><span><strong>Lihat Jadwal Presensi</strong><small>Jam dan ketentuan hari ini</small></span></a>
            <a class="dash-shortcut" href="{{ route('intern.leave') }}"><span><strong>Pengajuan Izin</strong><small>Ajukan izin atau sakit</small></span></a>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function getAttendanceLocation() {
    const form = document.getElementById('dashboardAttendanceForm');
    const message = document.getElementById('dashboardGpsMessage');
    const button = form?.querySelector('button');
    if (!form || !message || !button) return;
    if (!navigator.geolocation) { message.textContent = 'Browser tidak mendukung GPS.'; return; }
    button.disabled = true;
    message.textContent = 'Sedang mengambil lokasi GPS...';
    navigator.geolocation.getCurrentPosition(position => {
        form.querySelector('[name="latitude"]').value = position.coords.latitude;
        form.querySelector('[name="longitude"]').value = position.coords.longitude;
        form.querySelector('[name="accuracy"]').value = position.coords.accuracy;
        message.textContent = 'Lokasi ditemukan. Mengirim presensi...';
        form.submit();
    }, error => {
        message.textContent = error.code === 1 ? 'Izin lokasi ditolak. Aktifkan akses lokasi browser.' : 'Lokasi tidak ditemukan. Pastikan GPS aktif, lalu coba lagi.';
        button.disabled = false;
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
}
const attendanceCutoff = {{ now()->copy()->setTime(15, 0)->timestamp * 1000 }};
if (Date.now() < attendanceCutoff) setTimeout(() => location.reload(), attendanceCutoff - Date.now() + 250);
</script>
@endpush
