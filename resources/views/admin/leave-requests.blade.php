@extends('admin.layouts.app')

@section('title', 'Izin Peserta | Attendance Magangers')
@section('page_heading', 'Pengajuan Izin')
@section('page_description', 'Tinjau dan kelola pengajuan izin atau sakit dari peserta magang.')

@section('content')
<section class="panel">
    <div class="panel-head"><div><h2>Daftar pengajuan</h2><p>{{ $pendingRequestCount }} pengajuan masih menunggu tindak lanjut.</p></div></div>
    <form class="filters" method="GET" action="{{ route('admin.leave-requests') }}">
        <div class="field"><label for="status">Status tindak lanjut</label><select id="status" name="status"><option value="pending" @selected($statusFilter === 'pending')>Belum ditindaklanjuti</option><option value="processed" @selected($statusFilter === 'processed')>Sudah ditindaklanjuti</option><option value="all" @selected($statusFilter === 'all')>Semua pengajuan</option></select></div>
        <button class="btn" type="submit">Terapkan</button>
    </form>
    @if ($leaveRequests->isNotEmpty())
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Peserta</th><th>Jenis</th><th>Periode izin</th><th>Alasan</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
            @foreach ($leaveRequests as $leaveRequest)
                @php
                    $typeLabel = match (strtolower((string) $leaveRequest->request_type)) {
                        'sick', 'sakit' => 'Sakit',
                        'permission', 'izin', 'leave' => 'Izin',
                        default => ucfirst(str_replace('_', ' ', (string) $leaveRequest->request_type)),
                    };
                    $statusLabel = match ($leaveRequest->status) {
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => ucfirst((string) $leaveRequest->status),
                    };
                    $statusClass = match ($leaveRequest->status) {
                        'approved' => '',
                        'rejected' => 'rejected',
                        default => 'pending',
                    };
                @endphp
                <tr>
                    <td><span class="person-name">{{ $leaveRequest->applicant?->internAccount?->name ?? 'Peserta magang' }}</span><span class="person-email">{{ $leaveRequest->applicant?->internAccount?->email ?? '—' }}</span></td>
                    <td>{{ $typeLabel }}</td>
                    <td class="period">{{ $leaveRequest->start_date?->format('d/m/Y') ?? '—' }}<br>s.d. {{ $leaveRequest->end_date?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $leaveRequest->reason ?: '—' }}@if($leaveRequest->admin_notes)<span class="person-email">Catatan admin: {{ $leaveRequest->admin_notes }}</span>@endif</td>
                    <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                    <td>
                        @if ($leaveRequest->status === 'pending')
                            <form action="{{ route('admin.attendance-requests.review', $leaveRequest) }}" method="POST">
                                @csrf @method('PATCH')
                                <textarea class="review-notes" name="admin_notes" maxlength="2000" placeholder="Catatan admin (opsional)"></textarea>
                                <div class="review-buttons"><button class="review-approve" name="decision" value="approved" type="submit">Setujui</button><button class="review-reject" name="decision" value="rejected" type="submit">Tolak</button></div>
                            </form>
                        @else
                            <span class="person-email">{{ $leaveRequest->reviewed_at?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Sudah diproses' }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody></table></div>
        @if ($leaveRequests->hasPages())
            <nav class="pagination" aria-label="Navigasi halaman pengajuan"><span>Halaman {{ $leaveRequests->currentPage() }}</span><div class="pagination-actions"><a class="{{ $leaveRequests->onFirstPage() ? 'disabled' : '' }}" href="{{ $leaveRequests->previousPageUrl() ?? '#' }}" rel="prev">Sebelumnya</a><a class="{{ $leaveRequests->hasMorePages() ? '' : 'disabled' }}" href="{{ $leaveRequests->nextPageUrl() ?? '#' }}" rel="next">Berikutnya</a></div></nav>
        @endif
    @else
        <div class="empty">Tidak ada pengajuan pada filter ini.</div>
    @endif
</section>
@endsection
