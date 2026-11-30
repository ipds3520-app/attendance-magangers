@extends('admin.layouts.app')

@section('title', 'Beranda Admin | Attendance Magangers')
@section('page_heading', 'Beranda Admin')
@section('page_description', 'Pantau peserta magang yang sedang aktif dan tindak lanjut yang masih diperlukan.')

@section('content')
<section class="metrics" aria-label="Ringkasan admin">
    <article class="metric orange"><p class="metric-label">Peserta magang aktif</p><p class="metric-value">{{ $activeInternCount }}</p><p class="metric-hint">Aktif pada {{ today()->locale('id')->translatedFormat('d F Y') }}</p></article>
    <article class="metric"><p class="metric-label">Pengajuan izin menunggu</p><p class="metric-value">{{ $pendingRequestCount }}</p><p class="metric-hint">Perlu ditinjau admin</p></article>
    <article class="metric blue"><p class="metric-label">Koreksi presensi menunggu</p><p class="metric-value">{{ $pendingCorrectionCount }}</p><p class="metric-hint">Perlu ditinjau admin</p></article>
</section>

<section class="review-section" aria-labelledby="review-title">
    <div class="review-heading">
        <div><h2 id="review-title">Perlu ditinjau</h2><p>Lihat pengajuan yang membutuhkan tindak lanjut.</p></div>
        <span class="review-total">{{ $pendingRequestCount + $pendingCorrectionCount }}</span>
    </div>
    <div class="review-grid">
        <article class="review-panel">
            <h3>Pengajuan izin</h3>
            @if ($pendingRequestCount > 0)
                <p class="review-meta" style="margin-bottom:10px">Ada {{ $pendingRequestCount }} pengajuan izin atau sakit yang belum diproses.</p>
                <a class="btn" href="{{ route('admin.leave-requests', ['status' => 'pending']) }}">Buka menu Izin</a>
            @else
                <div class="review-empty" style="margin-top:10px">Tidak ada pengajuan izin yang menunggu.</div>
            @endif
        </article>
        <article class="review-panel">
            <div style="display:flex;justify-content:space-between;gap:8px;align-items:center"><h3>Koreksi presensi masuk</h3><span class="review-meta">{{ $pendingCorrectionCount }} menunggu</span></div>
            @if ($pendingCorrections->isNotEmpty())
                <div class="review-list">
                    @foreach ($pendingCorrections as $correction)
                        @php
                            $recordDate = $correction->schedule_date ?: $correction->check_in_at;
                        @endphp
                        <article class="review-item">
                            <div class="review-item-top"><div><strong style="font-size:11px">{{ $correction->intern_name ?: 'Peserta magang' }}</strong><p class="review-meta">{{ $recordDate ? \Illuminate\Support\Carbon::parse($recordDate)->locale('id')->translatedFormat('d F Y') : 'Tanggal tidak tersedia' }}</p></div><span class="badge pending">Menunggu</span></div>
                            <p class="review-meta">{{ $correction->reason ?: 'Tanpa keterangan.' }}</p>
                            <p class="review-reason">Presensi masuk diminta: {{ $correction->requested_check_in ? \Illuminate\Support\Carbon::parse($correction->requested_check_in)->format('H:i') : '—' }} WIB</p>
                            <form action="{{ route('admin.attendance-corrections.review', $correction->id) }}" method="POST">
                                @csrf @method('PATCH')
                                <textarea class="review-notes" name="admin_notes" maxlength="2000" placeholder="Catatan admin (opsional)"></textarea>
                                <div class="review-buttons"><button class="review-approve" name="decision" value="approved" type="submit">Setujui</button><button class="review-reject" name="decision" value="rejected" type="submit">Tolak</button></div>
                            </form>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="review-empty" style="margin-top:10px">Tidak ada koreksi presensi masuk yang menunggu.</div>
            @endif
        </article>
    </div>
</section>

<section class="panel" aria-labelledby="active-preview-title">
    <div class="panel-head"><div><h2 id="active-preview-title">Peserta magang aktif</h2><p>{{ $activeInternCount }} peserta aktif berdasarkan periode magang.</p></div><a class="btn" href="{{ route('admin.active-interns') }}">Lihat semua</a></div>
    @if ($activeInterns->isNotEmpty())
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Peserta</th><th>Program magang</th><th>Periode aktif</th></tr></thead><tbody>
            @foreach ($activeInterns as $intern)
                <tr><td><span class="person-name">{{ $intern->name }}</span><span class="person-email">{{ $intern->email }}</span></td><td>{{ $intern->internship_title ?: 'Program magang' }}</td><td class="period">{{ $intern->start_date ? \Illuminate\Support\Carbon::parse($intern->start_date)->format('d/m/Y') : '—' }} s.d. {{ $intern->end_date ? \Illuminate\Support\Carbon::parse($intern->end_date)->format('d/m/Y') : '—' }}</td></tr>
            @endforeach
        </tbody></table></div>
    @else
        <div class="empty">Belum ada peserta dalam masa magang aktif hari ini.</div>
    @endif
</section>
@endsection
