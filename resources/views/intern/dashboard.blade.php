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
    .dash-check-btn{width:100%;min-height:49px;border:0;border-radius:12px;padding:13px;background:linear-gradient(135deg,#F97316,#EA580C);color:white;font-size:12px;font-weight:750;cursor:pointer;box-shadow:0 5px 14px rgba(249,115,22,.15);transition:.2s}.dash-check-btn:hover{transform:translateY(-1px)}.dash-check-btn:active{transform:scale(.98)}.dash-check-btn:disabled{opacity:.65;cursor:wait;transform:none}.dash-checkout-btn{background:linear-gradient(135deg,#22C55E,#16A34A);box-shadow:0 5px 14px rgba(22,163,74,.14)}.dash-gps-message{font-size:11px;color:#64748B;line-height:1.65;margin-top:10px}
    .dash-completed{padding:14px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:13px;color:#166534}.dash-completed strong{font-size:12px;display:block;margin-bottom:5px}.dash-completed p{font-size:11px;line-height:1.75}.dash-no-schedule{padding:22px 14px;text-align:center;background:#FFFAF5;border:1px dashed #FED7AA;border-radius:14px}.dash-no-schedule-icon{font-size:30px;margin-bottom:9px}.dash-no-schedule strong{display:block;font-size:13px;margin-bottom:6px}.dash-no-schedule p{color:#64748B;font-size:11px;line-height:1.65}
    .dash-profile-list{display:flex;flex-direction:column}.dash-profile-item{padding:12px 0;border-bottom:1px solid #F1F5F9}.dash-profile-item:last-child{border-bottom:0}.dash-profile-item small{display:block;color:#64748B;font-size:10px;margin-bottom:4px}.dash-profile-item strong{display:block;font-size:12px;overflow-wrap:anywhere}.dash-profile-active{color:#15803D!important}
    .dash-shortcuts{display:grid;gap:9px;margin-top:14px}.dash-shortcut{display:flex;align-items:center;gap:10px;padding:11px;border:1px solid #E8EDF3;background:#F8FAFC;border-radius:12px;text-decoration:none;color:#334155;transition:.2s}.dash-shortcut:hover{border-color:#FED7AA;background:#FFF7ED}.dash-shortcut-icon{width:34px;height:34px;display:grid;place-items:center;background:#FFF7ED;border-radius:10px;font-size:16px;flex-shrink:0}.dash-shortcut strong{display:block;font-size:11px}.dash-shortcut small{display:block;font-size:10px;color:#64748B;margin-top:3px}
    @media(max-width:760px){.dashboard-wrap{gap:15px}.dash-welcome{padding:21px 18px;border-radius:18px}.dash-welcome:after{width:130px;height:130px;right:-45px;top:-48px;border-width:22px}.dash-tag{font-size:9px;margin-bottom:10px}.dash-welcome h2{font-size:21px}.dash-welcome p{font-size:12px}.dash-stats{gap:8px}.dash-stat{padding:12px 9px;border-radius:13px}.dash-stat-icon{width:31px;height:31px;font-size:15px;border-radius:9px;margin-bottom:9px}.dash-stat-value{font-size:17px}.dash-stat-label{font-size:9px}.progress-grid{gap:8px}.progress-card{padding:12px 10px}.progress-card-value{font-size:19px}.latest-card{padding:14px;align-items:flex-start}.dash-columns{grid-template-columns:1fr;gap:13px}.dash-panel{padding:17px 14px;border-radius:16px}.dash-times{gap:8px}.dash-time-box{padding:13px 10px}.dash-time-box strong{font-size:21px}.dash-details{gap:7px}}
    @media(max-width:360px){.dash-stat{padding:10px 7px}.dash-stat-value{font-size:15px}.dash-stat-label{font-size:8px}.dash-panel{padding:15px 11px}.dash-details{grid-template-columns:1fr}}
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
            <span class="dash-tag">&#x2726; ATTENDANCE MAGANGERS</span>
            <h2>Halo, {{ $intern->name }}! &#x1F44B;</h2>
            <p>Selamat datang di sistem presensi magang. Pantau jadwal dan kehadiranmu dengan mudah melalui dashboard ini.</p>
        </div>
    </section>


    <section class="dash-stats" aria-label="Ringkasan presensi hari ini">
        <div class="dash-stat"><div class="dash-stat-icon orange">&#x1F4C5;</div><h3 class="dash-stat-value">{{ $attendance ? 'Hadir' : ($schedule ? 'Belum Absen' : '-') }}</h3><p class="dash-stat-label">Status Hari Ini</p></div>
        <div class="dash-stat"><div class="dash-stat-icon green">&#x2600;</div><h3 class="dash-stat-value">{{ $attendance?->check_in_at ? $attendance->check_in_at->format('H:i') : '--:--' }}</h3><p class="dash-stat-label">Jam Check-in</p></div>
        <div class="dash-stat"><div class="dash-stat-icon yellow">&#x1F319;</div><h3 class="dash-stat-value">{{ $attendance?->check_out_at ? $attendance->check_out_at->format('H:i') : '--:--' }}</h3><p class="dash-stat-label">Jam Check-out</p></div>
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
                <p class="progress-card-label">Hadir tepat waktu</p>
                <p class="progress-card-value">{{ $onTimeAttendance }} kali</p>
                <p class="progress-card-hint">Total presensi berstatus hadir</p>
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
                <span class="latest-status {{ $latestStatus === 'late' ? 'late' : '' }}">{{ $latestStatus === 'late' ? 'Terlambat' : 'Hadir' }}</span>
            @endif
            <a class="latest-link" href="{{ route('intern.attendance.history') }}">Lihat riwayat</a>
        </div>
    </section>


    <section class="dash-columns">
        <div class="dash-panel">
            <div class="dash-panel-head"><h3>Profil Peserta</h3><p>Informasi akun magangmu</p></div>
            <div class="dash-profile-list">
                <div class="dash-profile-item"><small>Nama Lengkap</small><strong>{{ $intern->name }}</strong></div>
                <div class="dash-profile-item"><small>Email</small><strong>{{ $intern->email }}</strong></div>
                <div class="dash-profile-item"><small>Nomor Telepon</small><strong>{{ $intern->phone ?? '-' }}</strong></div>
                <div class="dash-profile-item"><small>Status Akun</small><strong class="dash-profile-active">&#x25CF; Aktif</strong></div>
            </div>
            <div class="dash-shortcuts">
                <a class="dash-shortcut" href="{{ route('intern.schedule') }}"><span class="dash-shortcut-icon">&#x1F4C5;</span><span><strong>Lihat Jadwal Absensi</strong><small>Jadwal hari ini dan check-in/check-out</small></span></a>
                <a class="dash-shortcut" href="{{ route('intern.profile') }}"><span class="dash-shortcut-icon">&#x1F464;</span><span><strong>Lihat Profil Lengkap</strong><small>Detail informasi peserta</small></span></a>
                <a class="dash-shortcut" href="{{ route('intern.leave') }}"><span class="dash-shortcut-icon">&#x1F4CB;</span><span><strong>Pengajuan Izin</strong><small>Ajukan izin atau sakit</small></span></a>
            </div>
        </div>
    </section>
</div>
@endsection
