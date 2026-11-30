@extends('admin.layouts.app')

@section('title', 'Riwayat Presensi | Attendance Magangers')
@section('page_heading', 'Riwayat Presensi')
@section('page_description', 'Cari dan saring riwayat presensi peserta berdasarkan bulan dan status.')

@section('content')
<section class="panel">
    <div class="panel-head"><div><h2>Riwayat presensi peserta</h2><p>Periode {{ \Illuminate\Support\Carbon::parse($startDate)->locale('id')->translatedFormat('F Y') }}, termasuk izin disetujui.</p></div></div>
    <form class="filters" method="GET" action="{{ route('admin.attendance-history') }}">
        <div class="field"><label for="month">Bulan riwayat</label><input id="month" type="month" name="month" value="{{ $month }}"></div>
        <div class="field"><label for="historySearch">Cari peserta</label><input id="historySearch" type="search" name="q" value="{{ $search }}" placeholder="Nama, email, program"></div>
        <div class="field"><label for="historyStatus">Status presensi</label><select id="historyStatus" name="status"><option value="all" @selected($statusFilter === 'all')>Semua status</option><option value="on_time" @selected($statusFilter === 'on_time')>Datang tepat waktu</option><option value="late" @selected($statusFilter === 'late')>Terlambat</option><option value="permission" @selected($statusFilter === 'permission')>Izin</option></select></div>
        <button class="btn" type="submit">Terapkan filter</button><a class="reset-btn" href="{{ route('admin.attendance-history') }}">Atur ulang</a>
    </form>
    @php($exportFilters = ['month' => $month, 'q' => $search, 'status' => $statusFilter])
    <div class="history-export-actions" aria-label="Ekspor riwayat yang sedang difilter">
        <span>Ekspor hasil</span>
        <a href="{{ route('admin.attendance-history.export', ['format' => 'csv'] + $exportFilters) }}">CSV</a>
        <a href="{{ route('admin.attendance-history.export', ['format' => 'excel'] + $exportFilters) }}">Excel (.xlsx)</a>
        <a href="{{ route('admin.attendance-history.export', ['format' => 'pdf'] + $exportFilters) }}" target="_blank" rel="noopener">PDF / Cetak</a>
    </div>
    @if ($historyRows->isNotEmpty())
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Tanggal</th><th>Peserta</th><th>Program</th><th>Presensi masuk</th><th>Presensi pulang</th><th>Status masuk</th></tr></thead><tbody>
            @foreach ($historyRows as $row)
                @php($rowStatus = strtolower((string) $row->status))
                <tr>
                    <td class="period">{{ \Illuminate\Support\Carbon::parse($row->record_date)->locale('id')->translatedFormat('d M Y') }}@if ($row->date_end && !\Illuminate\Support\Carbon::parse($row->record_date)->isSameDay($row->date_end))<br>s.d. {{ \Illuminate\Support\Carbon::parse($row->date_end)->locale('id')->translatedFormat('d M Y') }}@endif</td>
                    <td><span class="person-name">{{ $row->intern_name ?: 'Peserta magang' }}</span><span class="person-email">{{ $row->intern_email ?: '—' }}</span></td>
                    <td>{{ $row->program ?: 'Presensi' }}</td>
                    <td class="time">{{ $row->check_in ? \Illuminate\Support\Carbon::parse($row->check_in)->format('H:i') : '—' }}</td>
                    <td class="time">{{ $row->check_out ? \Illuminate\Support\Carbon::parse($row->check_out)->format('H:i') : '—' }}</td>
                    <td><span class="badge {{ $rowStatus === 'permission' ? 'permission' : ($rowStatus === 'late' ? 'late' : '') }}">{{ $rowStatus === 'permission' ? 'Izin' : ($rowStatus === 'late' ? 'Terlambat' : 'Datang tepat waktu') }}</span></td>
                </tr>
            @endforeach
        </tbody></table></div>
        @if ($historyRows->hasPages())
            <nav class="pagination" aria-label="Navigasi halaman riwayat"><span>Halaman {{ $historyRows->currentPage() }}</span><div class="pagination-actions"><a class="{{ $historyRows->onFirstPage() ? 'disabled' : '' }}" href="{{ $historyRows->previousPageUrl() ?? '#' }}" rel="prev">Sebelumnya</a><a class="{{ $historyRows->hasMorePages() ? '' : 'disabled' }}" href="{{ $historyRows->nextPageUrl() ?? '#' }}" rel="next">Berikutnya</a></div></nav>
        @endif
    @else
        <div class="empty">Tidak ada catatan yang cocok dengan filter ini.</div>
    @endif
</section>
@endsection
