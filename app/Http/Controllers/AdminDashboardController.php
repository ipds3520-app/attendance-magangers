<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function __invoke()
    {
        $date = today()->toDateString();
        $activeInterns = DB::table('users_intern as ui')
            ->join('internship_applicants as ia', 'ia.id', '=', 'ui.applicant_id')
            ->join('internship_requests as ir', 'ir.id', '=', 'ia.internship_request_id')
            ->where('ir.status', 'approved')
            ->whereDate('ir.end_date', '>=', $date)
            ->select([
                'ui.name',
                'ui.email',
                'ir.title as internship_title',
                'ir.start_date',
                'ir.end_date',
            ])
            ->selectRaw('COUNT(*) OVER() AS active_count')
            ->selectSub(
                DB::table('attendance_requests')->where('status', 'pending')->selectRaw('COUNT(*)'),
                'pending_request_count'
            )
            ->selectSub(
                DB::table('attendance_corrections')->where('status', 'pending')->selectRaw('COUNT(*)'),
                'pending_correction_count'
            )
            ->orderBy('ui.name')
            ->limit(8)
            ->get();
        $activeInternCount = (int) ($activeInterns->first()?->active_count ?? 0);

        if ($activeInterns->isNotEmpty()) {
            $pendingRequestCount = (int) $activeInterns->first()->pending_request_count;
            $pendingCorrectionCount = (int) $activeInterns->first()->pending_correction_count;
        } else {
            $pendingCounts = DB::query()
                ->selectSub(DB::table('attendance_requests')->where('status', 'pending')->selectRaw('COUNT(*)'), 'pending_request_count')
                ->selectSub(DB::table('attendance_corrections')->where('status', 'pending')->selectRaw('COUNT(*)'), 'pending_correction_count')
                ->first();
            $pendingRequestCount = (int) $pendingCounts->pending_request_count;
            $pendingCorrectionCount = (int) $pendingCounts->pending_correction_count;
        }

        $pendingCorrections = DB::table('attendance_corrections as ac')
            ->join('attendances as a', 'a.id', '=', 'ac.attendance_id')
            ->join('internship_applicants as ia', 'ia.id', '=', 'a.internship_applicant_id')
            ->leftJoin('users_intern as ui', 'ui.applicant_id', '=', 'ia.id')
            ->leftJoin('attendance_schedules as s', 's.id', '=', 'a.schedule_id')
            ->where('ac.status', 'pending')
            ->select([
                'ac.id',
                'ac.reason',
                'ac.requested_check_in',
                'ac.requested_check_out',
                'ui.name as intern_name',
                's.schedule_date',
                'a.check_in_at',
            ])
            ->orderByDesc('ac.created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'activeInternCount',
            'activeInterns',
            'pendingRequestCount',
            'pendingCorrectionCount',
            'pendingCorrections'
        ));
    }

    public function activeInterns(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['q'] ?? '');
        $activeInterns = DB::table('users_intern as ui')
            ->join('internship_applicants as ia', 'ia.id', '=', 'ui.applicant_id')
            ->join('internship_requests as ir', 'ir.id', '=', 'ia.internship_request_id')
            ->where('ir.status', 'approved')
            ->where('ir.end_date', '>=', today()->toDateString())
            ->select([
                'ui.name', 'ui.email', 'ir.title as program_title',
                'ir.start_date as program_start_date', 'ir.end_date as program_end_date',
            ])
            ->when($search !== '', function (QueryBuilder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (QueryBuilder $nestedQuery) use ($term): void {
                    $nestedQuery->whereRaw('LOWER(ui.name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(ui.email) LIKE ?', [$term]);
                });
            })
            ->orderBy('ui.name')
            ->simplePaginate(15)
            ->withQueryString();

        return view('admin.active-interns', compact('activeInterns', 'search'));
    }

    public function leaveRequests(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:all,pending,processed'],
        ]);
        $statusFilter = $filters['status'] ?? 'pending';
        $requestsQuery = AttendanceRequest::query()
            ->leftJoin('internship_applicants as ia', 'ia.id', '=', 'attendance_requests.internship_applicant_id')
            ->leftJoin('users_intern as ui', 'ui.applicant_id', '=', 'ia.id')
            ->select('attendance_requests.*', 'ui.name as intern_name', 'ui.email as intern_email')
            ->selectSub(
                AttendanceRequest::query()->where('status', 'pending')->selectRaw('COUNT(*)'),
                'pending_request_count'
            )
            ->when($statusFilter === 'pending', fn (Builder $query) => $query->where('attendance_requests.status', 'pending'))
            ->when($statusFilter === 'processed', fn (Builder $query) => $query->whereIn('attendance_requests.status', ['approved', 'rejected']))
            ->orderByRaw("CASE WHEN attendance_requests.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('attendance_requests.created_at');

        $leaveRequests = $requestsQuery->simplePaginate(15)->withQueryString();
        $pendingRequestCount = (int) ($leaveRequests->first()?->pending_request_count
            ?? AttendanceRequest::where('status', 'pending')->count());

        return view('admin.leave-requests', compact(
            'leaveRequests',
            'statusFilter',
            'pendingRequestCount'
        ));
    }

    public function attendanceHistory(Request $request)
    {
        $filters = $this->attendanceHistoryFilters($request);
        $historyRows = $this->attendanceHistoryQuery($filters)
            ->simplePaginate(20)
            ->withQueryString();

        return view('admin.attendance-history', compact('historyRows') + $filters);
    }

    public function exportAttendanceHistory(Request $request, string $format)
    {
        abort_unless(in_array($format, ['csv', 'excel', 'pdf'], true), 404);

        $filters = $this->attendanceHistoryFilters($request);
        $historyQuery = $this->attendanceHistoryQuery($filters);

        return match ($format) {
            'csv' => $this->downloadAttendanceCsv($historyQuery, $filters['month']),
            'excel' => $this->downloadAttendanceExcel($historyQuery, $filters['month']),
            'pdf' => view('admin.attendance-history-pdf', [
                'historyRows' => $historyQuery->get(),
                'month' => $filters['month'],
            ]),
        };
    }

    /**
     * @return array{month:string,startDate:string,endDate:string,search:string,statusFilter:string}
     */
    private function attendanceHistoryFilters(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,on_time,late,permission'],
        ]);
        $month = $validated['month'] ?? today()->format('Y-m');
        $monthDate = Carbon::createFromFormat('Y-m-d', $month.'-01');

        return [
            'month' => $month,
            'startDate' => $monthDate->copy()->startOfMonth()->toDateString(),
            'endDate' => $monthDate->copy()->endOfMonth()->toDateString(),
            'search' => trim($validated['q'] ?? ''),
            'statusFilter' => $validated['status'] ?? 'all',
        ];
    }

    /**
     * @param array{month:string,startDate:string,endDate:string,search:string,statusFilter:string} $filters
     */
    private function attendanceHistoryQuery(array $filters): QueryBuilder
    {
        $attendanceRows = DB::table('attendances as a')
            ->join('attendance_schedules as s', 's.id', '=', 'a.schedule_id')
            ->join('internship_applicants as ia', 'ia.id', '=', 'a.internship_applicant_id')
            ->leftJoin('users_intern as ui', 'ui.applicant_id', '=', 'ia.id')
            ->whereBetween('s.schedule_date', [$filters['startDate'], $filters['endDate']])
            ->select([
                's.schedule_date as record_date',
                DB::raw('NULL as date_end'),
                'ui.name as intern_name',
                'ui.email as intern_email',
                's.schedule_name as program',
                'a.check_in_at as check_in',
                'a.check_out_at as check_out',
                'a.status as status',
            ]);

        $permissionRows = DB::table('attendance_requests as r')
            ->join('internship_applicants as ia', 'ia.id', '=', 'r.internship_applicant_id')
            ->leftJoin('users_intern as ui', 'ui.applicant_id', '=', 'ia.id')
            ->whereIn('r.request_type', ['permission', 'izin', 'leave'])
            ->where('r.status', 'approved')
            ->where('r.start_date', '<=', $filters['endDate'])
            ->where('r.end_date', '>=', $filters['startDate'])
            ->select([
                'r.start_date as record_date',
                'r.end_date as date_end',
                'ui.name as intern_name',
                'ui.email as intern_email',
                DB::raw("'Izin' as program"),
                DB::raw('NULL as check_in'),
                DB::raw('NULL as check_out'),
                DB::raw("'permission' as status"),
            ]);

        $searchTerm = '%'.mb_strtolower($filters['search']).'%';

        return DB::query()
            ->fromSub($attendanceRows->unionAll($permissionRows), 'history')
            ->when($filters['search'] !== '', function (QueryBuilder $query) use ($searchTerm): void {
                $query->where(function (QueryBuilder $nestedQuery) use ($searchTerm): void {
                    $nestedQuery->whereRaw("LOWER(COALESCE(history.intern_name, '')) LIKE ?", [$searchTerm])
                        ->orWhereRaw("LOWER(COALESCE(history.intern_email, '')) LIKE ?", [$searchTerm])
                        ->orWhereRaw("LOWER(COALESCE(history.program, '')) LIKE ?", [$searchTerm]);
                });
            })
            ->when($filters['statusFilter'] !== 'all', function (QueryBuilder $query) use ($filters): void {
                $status = $filters['statusFilter'] === 'on_time' ? 'present' : $filters['statusFilter'];
                $query->where('history.status', $status);
            })
            ->orderByDesc('history.record_date')
            ->orderBy('history.intern_name');
    }

    private function downloadAttendanceCsv(QueryBuilder $historyQuery, string $month)
    {
        return response()->streamDownload(function () use ($historyQuery): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Tanggal', 'Sampai', 'Peserta', 'Email', 'Program', 'Presensi masuk', 'Presensi pulang', 'Status'], ',', '"', '');

            foreach ($historyQuery->cursor() as $row) {
                fputcsv($stream, $this->attendanceHistoryExportValues($row, true), ',', '"', '');
            }

            fclose($stream);
        }, 'riwayat-presensi-'.$month.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function downloadAttendanceExcel(QueryBuilder $historyQuery, string $month)
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'attendance-history-');
        abort_if($temporaryPath === false, 500, 'File Excel sementara tidak dapat dibuat.');

        $zip = new \ZipArchive();
        $opened = $zip->open($temporaryPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        abort_if($opened !== true, 500, 'File Excel tidak dapat dibuat.');

        $rows = [
            ['Tanggal', 'Sampai', 'Peserta', 'Email', 'Program', 'Presensi masuk', 'Presensi pulang', 'Status'],
        ];
        foreach ($historyQuery->get() as $row) {
            $rows[] = $this->attendanceHistoryExportValues($row);
        }

        $sheetRows = '';
        foreach ($rows as $rowIndex => $values) {
            $rowNumber = $rowIndex + 1;
            $cells = '';
            foreach ($values as $columnIndex => $value) {
                $columnName = chr(65 + $columnIndex);
                $cellValue = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value) ?? '';
                $escapedValue = htmlspecialchars($cellValue, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="'.$columnName.$rowNumber.'" t="inlineStr"><is><t xml:space="preserve">'.$escapedValue.'</t></is></c>';
            }
            $sheetRows .= '<row r="'.$rowNumber.'">'.$cells.'</row>';
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Riwayat Presensi" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
        $zip->close();

        return response()->download(
            $temporaryPath,
            'riwayat-presensi-'.$month.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /** @return list<string> */
    private function attendanceHistoryExportValues(object $row, bool $protectCsvFormulas = false): array
    {
        $recordDate = Carbon::parse($row->record_date)->format('Y-m-d');
        $endDate = $row->date_end ? Carbon::parse($row->date_end)->format('Y-m-d') : '';
        $checkIn = $row->check_in ? Carbon::parse($row->check_in)->format('H:i') : '';
        $checkOut = $row->check_out ? Carbon::parse($row->check_out)->format('H:i') : '';
        $values = [
            $recordDate,
            $endDate,
            (string) ($row->intern_name ?: 'Peserta magang'),
            (string) ($row->intern_email ?? ''),
            (string) ($row->program ?: 'Presensi'),
            $checkIn,
            $checkOut,
            $this->attendanceHistoryStatusLabel((string) $row->status),
        ];

        if ($protectCsvFormulas) {
            return array_map(static function (string $value): string {
                return preg_match('/^[\s]*[=+@-]/u', $value) === 1 ? "'".$value : $value;
            }, $values);
        }

        return $values;
    }

    private function attendanceHistoryStatusLabel(string $status): string
    {
        return match (strtolower($status)) {
            'permission' => 'Izin',
            'late' => 'Terlambat',
            default => 'Datang tepat waktu',
        };
    }

    public function reviewAttendanceRequest(Request $request, AttendanceRequest $attendanceRequest)
    {
        return $this->saveReview($request, $attendanceRequest, 'Pengajuan izin');
    }

    public function reviewAttendanceCorrection(Request $request, AttendanceCorrection $attendanceCorrection)
    {
        return $this->saveReview($request, $attendanceCorrection, 'Koreksi presensi');
    }

    private function saveReview(Request $request, AttendanceRequest|AttendanceCorrection $item, string $label)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($item->status !== 'pending') {
            return back()->with('review_error', 'Item ini sudah pernah diproses.');
        }

        if ($item instanceof AttendanceCorrection && !$item->attendance) {
            return back()->with('review_error', 'Data presensi yang diminta untuk dikoreksi tidak ditemukan.');
        }

        DB::transaction(function () use ($item, $validated, $request): void {
            if ($item instanceof AttendanceCorrection && $validated['decision'] === 'approved') {
                $attendance = $item->attendance;
                $attendanceChanges = [
                    'check_in_at' => $item->requested_check_in ?? $attendance->check_in_at,
                    'check_out_at' => $item->requested_check_out ?? $attendance->check_out_at,
                ];

                if ($item->requested_check_in && $attendance->schedule) {
                    $deadline = Carbon::parse(
                        $attendance->schedule->schedule_date->toDateString()
                        .' '.$attendance->schedule->start_time
                    );

                    $attendanceChanges['status'] = $item->requested_check_in->greaterThan($deadline)
                        ? 'late'
                        : 'present';
                }

                $attendance->update($attendanceChanges);
            }

            $item->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user('web')->id,
                'reviewed_at' => now(),
                'admin_notes' => $validated['admin_notes'] ?? null,
            ]);
        });

        $decisionLabel = $validated['decision'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('review_success', "{$label} berhasil {$decisionLabel}.");
    }
}
