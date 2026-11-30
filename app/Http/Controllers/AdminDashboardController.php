<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRequest;
use App\Models\UserIntern;
use Illuminate\Database\Eloquent\Builder;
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
            ->orderBy('ui.name')
            ->limit(8)
            ->get();
        $activeInternCount = (int) ($activeInterns->first()?->active_count ?? 0);

        $pendingCounts = DB::query()
            ->selectSub(
                DB::table('attendance_requests')->where('status', 'pending')->selectRaw('COUNT(*)'),
                'pending_request_count'
            )
            ->selectSub(
                DB::table('attendance_corrections')->where('status', 'pending')->selectRaw('COUNT(*)'),
                'pending_correction_count'
            )
            ->first();
        $pendingRequestCount = (int) $pendingCounts->pending_request_count;
        $pendingCorrectionCount = (int) $pendingCounts->pending_correction_count;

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
        $activeInterns = $this->activeInternsQuery(today()->toDateString())
            ->with('applicant.internshipRequest')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $nestedQuery) use ($term): void {
                    $nestedQuery->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                });
            })
            ->orderBy('name')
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
        $requestsQuery = AttendanceRequest::with('applicant.internAccount')
            ->when($statusFilter === 'pending', fn (Builder $query) => $query->where('status', 'pending'))
            ->when($statusFilter === 'processed', fn (Builder $query) => $query->whereIn('status', ['approved', 'rejected']))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        $leaveRequests = $requestsQuery->simplePaginate(15)->withQueryString();
        $pendingRequestCount = AttendanceRequest::where('status', 'pending')->count();

        return view('admin.leave-requests', compact(
            'leaveRequests',
            'statusFilter',
            'pendingRequestCount'
        ));
    }

    public function attendanceHistory(Request $request)
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = $filters['month'] ?? today()->format('Y-m');
        $monthDate = Carbon::createFromFormat('Y-m-d', $month.'-01');
        $startDate = $monthDate->copy()->startOfMonth()->toDateString();
        $endDate = $monthDate->copy()->endOfMonth()->toDateString();

        $attendanceRows = DB::table('attendances as a')
            ->join('attendance_schedules as s', 's.id', '=', 'a.schedule_id')
            ->join('internship_applicants as ia', 'ia.id', '=', 'a.internship_applicant_id')
            ->leftJoin('users_intern as ui', 'ui.applicant_id', '=', 'ia.id')
            ->whereBetween('s.schedule_date', [$startDate, $endDate])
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
            ->whereDate('r.start_date', '<=', $endDate)
            ->whereDate('r.end_date', '>=', $startDate)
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

        $historyQuery = $attendanceRows->unionAll($permissionRows);
        $historyRows = DB::query()
            ->fromSub($historyQuery, 'history')
            ->orderByDesc('record_date')
            ->orderBy('intern_name')
            ->simplePaginate(20)
            ->withQueryString();

        return view('admin.attendance-history', compact(
            'historyRows',
            'month',
            'startDate',
            'endDate'
        ));
    }

    public function reviewAttendanceRequest(Request $request, AttendanceRequest $attendanceRequest)
    {
        return $this->saveReview($request, $attendanceRequest, 'Pengajuan izin');
    }

    public function reviewAttendanceCorrection(Request $request, AttendanceCorrection $attendanceCorrection)
    {
        return $this->saveReview($request, $attendanceCorrection, 'Koreksi presensi');
    }

    private function activeInternsQuery(string $date): Builder
    {
        return UserIntern::whereHas('applicant.internshipRequest', function (Builder $query) use ($date): void {
            $query->where('status', 'approved')
                ->whereDate('end_date', '>=', $date);
        });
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
