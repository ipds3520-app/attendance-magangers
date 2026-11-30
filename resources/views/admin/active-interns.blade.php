@extends('admin.layouts.app')

@section('title', 'Peserta Aktif | Attendance Magangers')
@section('page_heading', 'Peserta Magang Aktif')
@section('page_description', 'Daftar peserta dengan pengajuan disetujui dan masa magang yang belum berakhir.')

@section('content')
<section class="panel">
    <div class="panel-head"><div><h2>Daftar peserta aktif</h2><p>Daftar tampil otomatis; kolom pencarian di bawah hanya untuk menyaringnya.</p></div></div>
    <form class="filters" method="GET" action="{{ route('admin.active-interns') }}">
        <div class="field"><label for="q">Cari peserta</label><input id="q" type="search" name="q" value="{{ $search }}" placeholder="Nama atau email"></div>
        <button class="btn" type="submit">Cari</button><a class="reset-btn" href="{{ route('admin.active-interns') }}">Atur ulang</a>
    </form>
    @if ($activeInterns->isNotEmpty())
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Peserta</th><th>Program</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr></thead><tbody>
            @foreach ($activeInterns as $intern)
                <tr>
                    <td><span class="person-name">{{ $intern->name }}</span><span class="person-email">{{ $intern->email }}</span></td>
                    <td>{{ $intern->program_title ?: 'Program magang' }}</td>
                    <td class="period">{{ $intern->program_start_date ? \Illuminate\Support\Carbon::parse($intern->program_start_date)->locale('id')->translatedFormat('d F Y') : '—' }}</td>
                    <td class="period">{{ $intern->program_end_date ? \Illuminate\Support\Carbon::parse($intern->program_end_date)->locale('id')->translatedFormat('d F Y') : '—' }}</td>
                    <td><span class="badge">Aktif</span></td>
                </tr>
            @endforeach
        </tbody></table></div>
        @if ($activeInterns->hasPages())
            <nav class="pagination" aria-label="Navigasi halaman peserta"><span>Halaman {{ $activeInterns->currentPage() }}</span><div class="pagination-actions"><a class="{{ $activeInterns->onFirstPage() ? 'disabled' : '' }}" href="{{ $activeInterns->previousPageUrl() ?? '#' }}" rel="prev">Sebelumnya</a><a class="{{ $activeInterns->hasMorePages() ? '' : 'disabled' }}" href="{{ $activeInterns->nextPageUrl() ?? '#' }}" rel="next">Berikutnya</a></div></nav>
        @endif
    @else
        <div class="empty">Tidak ada peserta magang aktif yang cocok dengan pencarian.</div>
    @endif
</section>
@endsection
