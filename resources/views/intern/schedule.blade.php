@extends('intern.layouts.app')

@section('title', 'Jadwal Presensi | Attendance Magangers')
@section('page_heading', 'Jadwal Presensi')
@section('page_description', 'Jadwal dan presensi untuk hari ini, ' . now()->locale('id')->translatedFormat('l, d F Y') . '.')

@section('content')
<style>
    .schedule-wrap{max-width:760px;margin:0 auto}
    .schedule-card{background:#fff;border:1px solid #F1F0ED;border-radius:20px;box-shadow:0 8px 28px rgba(15,23,42,.05);overflow:hidden}
    .schedule-card-head{padding:22px 24px;border-bottom:1px solid #F1F5F9}
    .schedule-active{display:inline-flex;align-items:center;gap:7px;padding:7px 10px;border-radius:30px;background:#DCFCE7;color:#166534;font-size:10px;font-weight:750;margin-bottom:12px}
    .schedule-dot{width:7px;height:7px;background:#22C55E;border-radius:50%}
    .schedule-card-head h2{font-size:20px;font-weight:800}
    .schedule-date{font-size:12px;color:#64748B;margin-top:6px}
    .schedule-card-body{padding:22px 24px}
    .schedule-times{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .schedule-time{position:relative;padding:17px;background:linear-gradient(145deg,#F7F9F7,#EEF2EF);border:1px solid #E0E7E1;border-radius:15px}
    .schedule-time small{display:block;color:#718078;font-size:11px;font-weight:700;margin-bottom:8px}
    .schedule-time strong{display:block;font-size:28px;color:#394A40;font-weight:800;font-variant-numeric:tabular-nums;letter-spacing:-.04em}
    .schedule-time span{display:block;color:#849188;font-size:10px;margin-top:3px}
    .schedule-details{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;margin-top:10px}
    .schedule-detail{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 15px;background:#F8FAF8;border:1px solid #E8ECE9;border-radius:12px;color:#718078;font-size:11px}
    .schedule-detail strong{color:#43534A;font-size:12px;font-weight:750}
    .schedule-divider{border:0;border-top:1px solid #E8EDF3;margin:20px 0}
    .schedule-alert{padding:12px 14px;border-radius:11px;margin-bottom:13px;font-size:12px;line-height:1.6}
    .schedule-alert.success{background:#DCFCE7;color:#166534;border:1px solid #BBF7D0}
    .schedule-alert.error{background:#FEE2E2;color:#991B1B;border:1px solid #FECACA}
    .attendance-state{display:flex;gap:11px;align-items:flex-start;padding:14px;background:#F8FAFC;border:1px solid #E8EDF3;border-radius:13px;margin-bottom:13px}
    .attendance-state.success{background:#F0FDF4;border-color:#DCFCE7}
    .state-icon{width:34px;height:34px;display:grid;place-items:center;flex-shrink:0;border-radius:10px;background:#FFF7ED;color:#EA580C;font-weight:800}
    .attendance-state.success .state-icon{background:#DCFCE7;color:#15803D}
    .attendance-state strong{display:block;font-size:12px;margin:2px 0 5px}
    .attendance-state p{font-size:11px;color:#64748B;line-height:1.65}
    .attendance-complete{padding:15px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:13px;color:#166534}
    .attendance-complete strong{display:block;font-size:12px;margin-bottom:6px}
    .attendance-complete p{font-size:11px;line-height:1.8}
    .attendance-button{width:100%;min-height:48px;border:0;border-radius:12px;padding:13px;background:linear-gradient(135deg,#F97316,#EA580C);color:#fff;font-size:12px;font-weight:750;cursor:pointer;transition:.2s}
    .attendance-button:hover{transform:translateY(-1px)}
    .attendance-button:disabled{opacity:.65;cursor:wait;transform:none}
    .attendance-button.checkout{background:linear-gradient(135deg,#22C55E,#16A34A)}
    .gps-message{min-height:18px;margin-top:10px;color:#64748B;font-size:11px;line-height:1.6}
    .schedule-empty{padding:42px 22px;text-align:center}
    .schedule-empty-icon{width:52px;height:52px;display:grid;place-items:center;margin:0 auto 13px;border-radius:16px;background:#FFF7ED;color:#EA580C;font-size:24px}
    .schedule-empty h2{font-size:15px;margin-bottom:7px}
    .schedule-empty p{max-width:360px;margin:0 auto;color:#64748B;font-size:11px;line-height:1.7}
    @keyframes schedulePulse{50%{box-shadow:0 0 0 5px rgba(34,197,94,.12)}}
    .schedule-card{animation:pageEnter .6s cubic-bezier(.2,.75,.25,1) both;transition:transform .25s ease,box-shadow .25s ease}
    .schedule-card:hover{box-shadow:0 16px 38px rgba(15,23,42,.08);transform:translateY(-2px)}
    .schedule-dot{animation:schedulePulse 2s ease-in-out infinite}
    .schedule-time,.schedule-detail{transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease}
    .schedule-time:hover,.schedule-detail:hover{transform:translateY(-2px);border-color:#C9D5CB;box-shadow:0 8px 18px rgba(48,68,54,.06)}
    .attendance-button:active{transform:scale(.985)}
    .schedule-empty{animation:pageEnter .55s .12s both}
    @media(max-width:520px){.schedule-card-head{padding:19px}.schedule-card-body{padding:18px 16px}.schedule-times{gap:8px}.schedule-time{padding:14px 12px}.schedule-time strong{font-size:24px}.schedule-details{gap:8px}}
</style>

<div class="schedule-wrap">
    <section class="schedule-card" aria-label="Jadwal presensi hari ini">
        @if (session('success'))
            <div class="schedule-alert success" style="margin:16px 18px 0">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="schedule-alert error" style="margin:16px 18px 0">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="schedule-alert error" style="margin:16px 18px 0">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        @if ($schedule)
            <header class="schedule-card-head">
                <span class="schedule-active"><span class="schedule-dot"></span>Jadwal aktif hari ini</span>
                <h2>{{ $schedule->schedule_name ?? 'Jadwal Presensi' }}</h2>
                <p class="schedule-date">{{ $schedule->schedule_date->locale('id')->translatedFormat('l, d F Y') }}</p>
            </header>

            <div class="schedule-card-body">
                <div class="schedule-times">
                    <div class="schedule-time"><small>Jam masuk</small><strong>{{ substr((string) $schedule->start_time, 0, 5) }}</strong><span>WIB</span></div>
                    <div class="schedule-time"><small>Jam pulang</small><strong>{{ substr((string) $schedule->end_time, 0, 5) }}</strong><span>WIB</span></div>
                </div>
                <div class="schedule-details">
                    <div class="schedule-detail">Radius presensi<strong>{{ $schedule->allowed_radius }} meter</strong></div>
                </div>

                <hr class="schedule-divider">

                @if ($permissionToday)
                    <div class="attendance-state"><div><strong>Presensi dinonaktifkan hari ini</strong><p>Pengajuan izinmu untuk hari ini {{ $permissionToday->status === 'approved' ? 'sudah disetujui' : 'sedang menunggu persetujuan' }}. Presensi masuk dan pulang tidak dapat dilakukan.</p></div></div>
                    <button type="button" class="attendance-button" disabled>Hari izin</button>
                @elseif ($attendance?->check_out_at)
                    <div class="attendance-complete"><strong>Presensi hari ini sudah lengkap</strong><p>Presensi masuk: {{ $attendance->check_in_at->format('H:i:s') }} WIB<br>Presensi pulang: {{ $attendance->check_out_at->format('H:i:s') }} WIB</p></div>
                @elseif ($isCheckoutTime && $attendance?->check_in_at)
                    <div class="attendance-state success"><span class="state-icon">✓</span><div><strong>Presensi masuk tercatat</strong><p>Kamu masuk pukul {{ $attendance->check_in_at->format('H:i:s') }} WIB. Presensi pulang sudah tersedia.</p></div></div>
                    <form id="checkOutForm" action="{{ route('intern.attendance.checkout') }}" method="POST">@csrf<input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy"><button type="button" class="attendance-button checkout" onclick="getLocation('checkOutForm')">Presensi pulang</button></form>
                @elseif ($isCheckoutTime)
                    <div class="attendance-state"><span class="state-icon">!</span><div><strong>Waktu presensi masuk sudah ditutup</strong><p>Presensi pulang tersedia setelah presensi masuk tercatat.</p></div></div>
                @elseif ($attendance?->check_in_at)
                    <div class="attendance-state success"><span class="state-icon">✓</span><div><strong>Presensi masuk tercatat</strong><p>Kamu masuk pukul {{ $attendance->check_in_at->format('H:i:s') }} WIB. Tombol presensi pulang aktif mulai pukul 15.00 WIB.</p></div></div>
                    <button type="button" class="attendance-button" disabled>Presensi masuk sudah dilakukan</button>
                @else
                    <div class="attendance-state"><span class="state-icon">!</span><div><strong>Belum melakukan presensi masuk</strong><p>Aktifkan GPS dan pastikan kamu berada dalam radius lokasi magang.</p></div></div>
                    <form id="checkInForm" action="{{ route('intern.attendance.checkin') }}" method="POST">@csrf<input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy"><button type="button" class="attendance-button" onclick="getLocation('checkInForm')">Presensi masuk</button></form>
                @endif
                <p id="gpsMessage" class="gps-message" aria-live="polite"></p>
            </div>
        @else
            <div class="schedule-empty">
                <div class="schedule-empty-icon" aria-hidden="true">◷</div>
                <h2>Belum ada jadwal aktif</h2>
                <p>Jadwal presensi untuk hari ini belum tersedia. Silakan cek kembali nanti.</p>
            </div>
        @endif
    </section>
</div>
@include('intern.partials.attendance-history')
@endsection

@push('scripts')
<script>
function getLocation(formId) {
    const message = document.getElementById('gpsMessage');
    const form = document.getElementById(formId);
    if (!form || !message) return;

    const button = form.querySelector('button');
    if (!navigator.geolocation) {
        message.textContent = 'Browser tidak mendukung GPS.';
        return;
    }

    button.disabled = true;
    message.textContent = 'Sedang mengambil lokasi GPS...';
    navigator.geolocation.getCurrentPosition(function (position) {
        form.querySelector('[name="latitude"]').value = position.coords.latitude;
        form.querySelector('[name="longitude"]').value = position.coords.longitude;
        form.querySelector('[name="accuracy"]').value = position.coords.accuracy;
        message.textContent = 'Lokasi ditemukan. Mengirim presensi...';
        form.submit();
    }, function (error) {
        const messages = {
            1: 'Izin lokasi ditolak. Aktifkan akses lokasi browser.',
            2: 'Lokasi tidak ditemukan. Pastikan GPS aktif.',
            3: 'Pengambilan lokasi terlalu lama. Coba lagi.'
        };
        message.textContent = messages[error.code] || 'Terjadi kesalahan saat mengambil lokasi.';
        button.disabled = false;
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
}
const attendanceCutoff = {{ now()->copy()->setTime(15, 0)->timestamp * 1000 }};
if (Date.now() < attendanceCutoff) setTimeout(() => location.reload(), attendanceCutoff - Date.now() + 250);
</script>
@endpush
