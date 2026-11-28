@extends('intern.layouts.app')

@section('title', 'Profil Peserta | Attendance Magangers')
@section('page_heading', 'Profil Peserta')
@section('page_description', 'Informasi akun dan program magangmu.')

@section('content')
<style>
    @keyframes profileRise{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
    @keyframes avatarPop{0%{opacity:0;transform:scale(.78) rotate(-8deg)}70%{transform:scale(1.05) rotate(2deg)}100%{opacity:1;transform:scale(1) rotate(0)}}
    @keyframes profileFloat{0%,100%{transform:translate(0,0)}50%{transform:translate(-10px,8px)}}
    .profile-page{max-width:860px;margin:0 auto;display:flex;flex-direction:column;gap:16px;animation:profileRise .65s cubic-bezier(.2,.75,.25,1) both}
    .profile-card{background:#fff;border:1px solid rgba(241,240,237,.9);border-radius:24px;box-shadow:0 16px 45px rgba(124,45,18,.075);overflow:hidden;transition:box-shadow .3s ease,transform .3s ease}
    .profile-card:hover{box-shadow:0 20px 55px rgba(124,45,18,.11);transform:translateY(-2px)}
    .profile-hero{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;gap:17px;min-height:150px;padding:28px;background:linear-gradient(118deg,#C2410C 0%,#F97316 52%,#FB923C 100%);color:#fff}
    .profile-hero:before,.profile-hero:after{position:absolute;z-index:-1;content:"";border:1px solid rgba(255,255,255,.2);border-radius:50%;pointer-events:none}
    .profile-hero:before{width:210px;height:210px;right:-40px;top:-125px;box-shadow:0 0 0 22px rgba(255,255,255,.045),0 0 0 46px rgba(255,255,255,.035);animation:profileFloat 7s ease-in-out infinite}
    .profile-hero:after{width:90px;height:90px;right:170px;bottom:-65px;background:rgba(255,255,255,.08)}
    .profile-avatar{width:66px;height:66px;display:grid;place-items:center;flex-shrink:0;border:1px solid rgba(255,255,255,.75);border-radius:21px;background:linear-gradient(145deg,rgba(255,255,255,.95),rgba(255,247,237,.78));color:#C2410C;font-size:23px;font-weight:900;text-transform:uppercase;box-shadow:0 10px 24px rgba(124,45,18,.2);animation:avatarPop .65s .12s cubic-bezier(.2,.8,.25,1) both}
    .profile-identity{position:relative;min-width:0;flex:1}.profile-identity h2{font-size:clamp(18px,3vw,23px);letter-spacing:-.45px;overflow-wrap:anywhere}.profile-identity p{margin-top:6px;color:rgba(255,255,255,.82);font-size:12px;overflow-wrap:anywhere}
    .profile-active{display:inline-flex;align-items:center;gap:7px;padding:8px 11px;border:1px solid rgba(255,255,255,.3);border-radius:24px;background:rgba(255,255,255,.16);color:#fff;font-size:10px;font-weight:800;white-space:nowrap;backdrop-filter:blur(8px)}
    .profile-active:before{content:"";width:7px;height:7px;border-radius:50%;background:#86EFAC;box-shadow:0 0 0 4px rgba(134,239,172,.16)}
    .profile-section{padding:23px 25px;animation:profileRise .65s .12s both}.profile-section+.profile-section{border-top:1px solid #F1F5F9;animation-delay:.22s}
    .profile-section-head{display:flex;align-items:flex-start;gap:11px;margin-bottom:16px}.profile-section-head:before{content:"";width:4px;height:30px;flex-shrink:0;border-radius:5px;background:linear-gradient(#FB923C,#EA580C)}.profile-section-head h3{font-size:13px;font-weight:850;letter-spacing:.1px}.profile-section-head p{margin-top:4px;color:#64748B;font-size:10px;line-height:1.6}
    .profile-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
    .profile-field{position:relative;min-width:0;padding:15px;background:linear-gradient(145deg,#fff,#FFFEFC);border:1px solid #EDF0F3;border-radius:15px;transition:transform .24s ease,border-color .24s ease,box-shadow .24s ease}
    .profile-field:hover{transform:translateY(-3px);border-color:#FDBA74;box-shadow:0 9px 20px rgba(194,65,12,.07)}
    .profile-field small{display:block;color:#94A3B8;font-size:9px;font-weight:750;letter-spacing:.045em;text-transform:uppercase;margin-bottom:7px}
    .profile-field strong{display:block;color:#1E293B;font-size:12px;line-height:1.55;overflow-wrap:anywhere}
    .profile-program{position:relative;overflow:hidden;display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:13px;padding:15px 16px;border:1px solid #FED7AA;border-radius:15px;background:linear-gradient(110deg,#FFF7ED,#FFEDD5)}
    .profile-program:after{position:absolute;right:18px;top:-25px;width:80px;height:80px;content:"";border:12px solid rgba(249,115,22,.07);border-radius:50%;pointer-events:none}
    .profile-program strong{position:relative;z-index:1;font-size:12px}.profile-program span{position:relative;z-index:1;padding:7px 10px;border:1px solid #BBF7D0;border-radius:18px;background:rgba(240,253,244,.9);color:#166534;font-size:9px;font-weight:850;white-space:nowrap}
    .profile-empty{padding:16px;background:#F8FAFC;border:1px dashed #CBD5E1;border-radius:14px;color:#64748B;font-size:11px;line-height:1.7}
    @media(max-width:520px){.profile-page{gap:13px}.profile-card{border-radius:20px}.profile-hero{min-height:130px;padding:20px 17px;gap:13px}.profile-avatar{width:54px;height:54px;border-radius:17px;font-size:19px}.profile-active{padding:7px 9px;font-size:9px}.profile-section{padding:19px 16px}.profile-grid{gap:8px}.profile-field{padding:12px 10px;border-radius:13px}.profile-field strong{font-size:11px}}
    @media(max-width:380px){.profile-hero{align-items:flex-start;flex-wrap:wrap}.profile-active{margin-left:67px;margin-top:-8px}.profile-grid{grid-template-columns:1fr}.profile-section-head{margin-bottom:12px}}
    @media(prefers-reduced-motion:reduce){.profile-page,.profile-section,.profile-section+.profile-section,.profile-avatar,.profile-hero:before{animation:none!important}.profile-card,.profile-field{transition:none}.profile-card:hover,.profile-field:hover{transform:none}}
</style>

<div class="profile-page">
    <section class="profile-card" aria-label="Informasi profil peserta">
        <header class="profile-hero">
            <div class="profile-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::substr($intern->name, 0, 1) }}</div>
            <div class="profile-identity">
                <h2>{{ $intern->name }}</h2>
                <p>{{ $intern->email }}</p>
            </div>
            <span class="profile-active">Akun aktif</span>
        </header>

        <section class="profile-section" aria-labelledby="account-title">
            <div class="profile-section-head">
                <h3 id="account-title">Informasi akun</h3>
                <p>Informasi peserta yang terhubung ke akun presensimu.</p>
            </div>
            <div class="profile-grid">
                <div class="profile-field"><small>Nama lengkap</small><strong>{{ $intern->name }}</strong></div>
                <div class="profile-field"><small>Email</small><strong>{{ $intern->email }}</strong></div>
                <div class="profile-field"><small>Nomor telepon</small><strong>{{ $intern->phone ?: 'Belum diisi' }}</strong></div>
                <div class="profile-field"><small>Status akun</small><strong style="color:#15803D">Aktif</strong></div>
            </div>
        </section>

        <section class="profile-section" aria-labelledby="program-title">
            <div class="profile-section-head">
                <h3 id="program-title">Program magang</h3>
                <p>Periode dan status pengajuan magangmu.</p>
            </div>
            @if ($internshipRequest)
                <div class="profile-program">
                    <strong>{{ $internshipRequest->title ?: 'Program magang' }}</strong>
                    <span>Pengajuan disetujui</span>
                </div>
                <div class="profile-grid">
                    <div class="profile-field"><small>Mulai magang</small><strong>{{ $internshipRequest->start_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}</strong></div>
                    <div class="profile-field"><small>Selesai magang</small><strong>{{ $internshipRequest->end_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}</strong></div>
                </div>
            @else
                <div class="profile-empty">Informasi program magang belum tersedia pada akunmu.</div>
            @endif
        </section>
    </section>
</div>
@endsection
