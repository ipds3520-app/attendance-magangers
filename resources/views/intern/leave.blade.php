@extends('intern.layouts.app')

@section('title', 'Pengajuan Izin | Attendance Magangers')
@section('page_heading', 'Pengajuan Izin')
@section('page_description', 'Kirim pengajuan izin atau sakit dan pantau hasil peninjauannya.')

@section('content')
<style>
    .leave-page{max-width:980px;margin:0 auto;display:grid;grid-template-columns:minmax(280px,.88fr) minmax(0,1.12fr);gap:15px;align-items:start}
    .leave-panel{background:#fff;border:1px solid #F1F0ED;border-radius:19px;box-shadow:0 8px 28px rgba(15,23,42,.05);overflow:hidden;animation:pageEnter .55s both}
    .leave-panel:nth-child(2){animation-delay:.1s}
    .leave-head{padding:19px 20px;border-bottom:1px solid #F1F5F9}
    .leave-head h2{font-size:14px;font-weight:850}.leave-head p{margin-top:5px;color:#64748B;font-size:10px;line-height:1.6}
    .leave-form{padding:19px 20px}
    .leave-alert{padding:11px 12px;margin-bottom:14px;border-radius:10px;font-size:11px;line-height:1.6}
    .leave-alert.success{background:#F0FDF4;border:1px solid #BBF7D0;color:#166534}
    .leave-alert.error{background:#FEF2F2;border:1px solid #FECACA;color:#991B1B}
    .leave-field{margin-bottom:14px}.leave-field label{display:block;margin-bottom:7px;color:#334155;font-size:10px;font-weight:800}
    .leave-field input,.leave-field select,.leave-field textarea{width:100%;min-height:43px;padding:10px 11px;border:1px solid #DDE4EC;border-radius:10px;background:#fff;color:#1E293B;font:inherit;font-size:11px;outline:none;transition:border-color .2s,box-shadow .2s}
    .leave-field textarea{min-height:105px;resize:vertical;line-height:1.6}.leave-field input:focus,.leave-field select:focus,.leave-field textarea:focus{border-color:#F97316;box-shadow:0 0 0 3px rgba(249,115,22,.12)}
    .leave-dates{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
    .leave-field-error{display:block;margin-top:5px;color:#DC2626;font-size:9px;line-height:1.5}
    .leave-hint{margin:-4px 0 14px;color:#94A3B8;font-size:9px;line-height:1.6}
    .leave-submit{width:100%;min-height:45px;border:0;border-radius:11px;background:linear-gradient(110deg,#F97316,#EA580C);color:#fff;font-size:11px;font-weight:850;cursor:pointer;box-shadow:0 7px 17px rgba(234,88,12,.16);transition:transform .2s,box-shadow .2s}
    .leave-submit:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(234,88,12,.22)}
    .leave-list{display:flex;flex-direction:column;gap:10px;padding:15px}
    .leave-record{padding:13px;background:#FFFEFC;border:1px solid #EDF0F3;border-radius:13px;transition:transform .2s,border-color .2s,box-shadow .2s}
    .leave-record:hover{transform:translateY(-2px);border-color:#FED7AA;box-shadow:0 8px 18px rgba(194,65,12,.06)}
    .leave-record-top{display:flex;justify-content:space-between;align-items:center;gap:10px}
    .leave-kind{font-size:11px;font-weight:850}.leave-daterange{margin-top:5px;color:#64748B;font-size:9px}
    .leave-reason{margin-top:9px;color:#475569;font-size:10px;line-height:1.65;overflow-wrap:anywhere}
    .leave-admin-note{margin-top:9px;padding:9px 10px;background:#F8FAFC;border-radius:9px;color:#475569;font-size:9px;line-height:1.6}
    .leave-status{display:inline-flex;padding:6px 9px;border-radius:18px;background:#FEF3C7;color:#92400E;font-size:9px;font-weight:850;white-space:nowrap}
    .leave-status.approved{background:#DCFCE7;color:#166534}.leave-status.rejected{background:#FEE2E2;color:#991B1B}
    .leave-empty{padding:28px 16px;text-align:center;color:#64748B;font-size:10px;line-height:1.7}
    .leave-pagination{display:flex;justify-content:space-between;align-items:center;gap:9px;padding:12px 15px;border-top:1px solid #F1F5F9;color:#64748B;font-size:9px}
    .leave-pagination-actions{display:flex;gap:6px}.leave-pagination a{padding:7px 9px;border:1px solid #E8EDF3;border-radius:8px;color:#475569;text-decoration:none;font-weight:750}.leave-pagination a.disabled{opacity:.45;pointer-events:none}
    @media(max-width:760px){.leave-page{grid-template-columns:1fr}.leave-panel:nth-child(2){animation-delay:.05s}}
    @media(max-width:420px){.leave-head{padding:16px}.leave-form{padding:16px}.leave-dates{grid-template-columns:1fr;gap:0}.leave-record-top{align-items:flex-start}}
</style>

<div class="leave-page">
    <section class="leave-panel" aria-labelledby="leave-form-title">
        <header class="leave-head">
            <h2 id="leave-form-title">Buat pengajuan</h2>
            <p>Isi informasi dengan benar. Admin akan meninjau pengajuanmu.</p>
        </header>
        <form class="leave-form" action="{{ route('intern.leave.submit') }}" method="POST">
            @csrf
            @if (session('success'))
                <div class="leave-alert success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="leave-alert error">Periksa kembali data pengajuan yang kamu isi.</div>
            @endif

            <div class="leave-field">
                <label for="request_type">Jenis pengajuan</label>
                <select id="request_type" name="request_type" required>
                    <option value="">Pilih jenis pengajuan</option>
                    <option value="permission" @selected(old('request_type') === 'permission')>Izin</option>
                    <option value="sick" @selected(old('request_type') === 'sick')>Sakit</option>
                </select>
                @error('request_type')<span class="leave-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="leave-dates">
                <div class="leave-field">
                    <label for="start_date">Tanggal mulai</label>
                    <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" min="{{ today()->toDateString() }}" max="{{ $internshipEndDate ?? '' }}" required>
                    @error('start_date')<span class="leave-field-error">{{ $message }}</span>@enderror
                </div>
                <div class="leave-field">
                    <label for="end_date">Tanggal selesai</label>
                    <input id="end_date" type="date" name="end_date" value="{{ old('end_date') }}" min="{{ today()->toDateString() }}" max="{{ $internshipEndDate ?? '' }}" required>
                    @error('end_date')<span class="leave-field-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="leave-field">
                <label for="reason">Alasan</label>
                <textarea id="reason" name="reason" maxlength="2000" placeholder="Jelaskan alasan pengajuanmu..." required>{{ old('reason') }}</textarea>
                @error('reason')<span class="leave-field-error">{{ $message }}</span>@enderror
            </div>

            <p class="leave-hint">Rentang tanggal tidak boleh bertumpang tindih dengan pengajuan yang sedang menunggu atau sudah disetujui.</p>
            <button class="leave-submit" type="submit">Kirim pengajuan</button>
        </form>
    </section>

    <section class="leave-panel" aria-labelledby="leave-history-title">
        <header class="leave-head">
            <h2 id="leave-history-title">Pengajuan saya</h2>
            <p>Status dan catatan dari admin untuk pengajuanmu.</p>
        </header>

        @if ($requests->isNotEmpty())
            <div class="leave-list">
                @foreach ($requests as $leaveRequest)
                    @php
                        $requestTypeLabel = match (strtolower((string) $leaveRequest->request_type)) {
                            'sick', 'sakit' => 'Sakit',
                            'permission', 'izin', 'leave' => 'Izin',
                            default => ucfirst(str_replace('_', ' ', (string) $leaveRequest->request_type)),
                        };
                        $status = strtolower((string) $leaveRequest->status);
                        $statusLabel = match ($status) {
                            'pending' => 'Menunggu',
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => ucfirst($status ?: 'Tercatat'),
                        };
                    @endphp
                    <article class="leave-record">
                        <div class="leave-record-top">
                            <div><p class="leave-kind">{{ $requestTypeLabel }}</p><p class="leave-daterange">{{ $leaveRequest->start_date?->locale('id')->translatedFormat('d F Y') ?? '-' }} &ndash; {{ $leaveRequest->end_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}</p></div>
                            <span class="leave-status {{ in_array($status, ['approved', 'rejected'], true) ? $status : '' }}">{{ $statusLabel }}</span>
                        </div>
                        <p class="leave-reason">{{ $leaveRequest->reason }}</p>
                        @if ($leaveRequest->admin_notes)
                            <p class="leave-admin-note"><strong>Catatan admin:</strong> {{ $leaveRequest->admin_notes }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
            @if ($requests->hasPages())
                <nav class="leave-pagination" aria-label="Navigasi halaman pengajuan">
                    <span>Halaman {{ $requests->currentPage() }} dari {{ $requests->lastPage() }}</span>
                    <div class="leave-pagination-actions">
                        <a class="{{ $requests->onFirstPage() ? 'disabled' : '' }}" href="{{ $requests->previousPageUrl() ?? '#' }}" rel="prev">Sebelumnya</a>
                        <a class="{{ $requests->hasMorePages() ? '' : 'disabled' }}" href="{{ $requests->nextPageUrl() ?? '#' }}" rel="next">Berikutnya</a>
                    </div>
                </nav>
            @endif
        @else
            <div class="leave-empty">Belum ada pengajuan izin atau sakit. Pengajuan yang kamu kirim akan muncul di sini.</div>
        @endif
    </section>
</div>
@endsection
