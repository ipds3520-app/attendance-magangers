<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRequest;
use App\Models\AttendanceSchedule;
use App\Models\UserIntern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:all,present,late,pending'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $selectedDate = isset($filters['date'])
            ? Carbon::parse($filters['date'])->toDateString()
            : today()->toDateString();
        $statusFilter = $filters['status'] ?? 'all';
        $search = trim($filters['q'] ?? '');

        $schedule = AttendanceSchedule::whereDate('schedule_date', $selectedDate)
            ->first();

        $activeRequest = static function (Builder $query) use ($selectedDate): void {
            $query->where('status', 'approved')
                ->whereDate('start_date', '<=', $selectedDate)
                ->whereDate('end_date', '>=', $selectedDate);
        };

        $activeInternsQuery = UserIntern::whereHas(
            'applicant.internshipRequest',
            $activeRequest
        );

        $activeInternCount = (clone $activeInternsQuery)->count();
        $dailyAttendances = Attendance::whereHas(
            'applicant.internshipRequest',
            $activeRequest
        )
            ->when(
                $schedule,
                fn (Builder $query) => $query->where('schedule_id', $schedule->id),
                fn (Builder $query) => $query->whereRaw('1 = 0')
            );

        $presentCount = (clone $dailyAttendances)
            ->where('status', 'present')
            ->count();
        $lateCount = (clone $dailyAttendances)
            ->where('status', 'late')
            ->count();
        $checkedInCount = (clone $dailyAttendances)->count();
        $pendingCount = max(0, $activeInternCount - $checkedInCount);

        $interns = (clone $activeInternsQuery)
            ->with([
                'applicant.internshipRequest',
                'applicant.attendances' => function ($query) use ($schedule): void {
                    $query->when(
                        $schedule,
                        fn ($attendanceQuery) => $attendanceQuery->where('schedule_id', $schedule->id),
                        fn ($attendanceQuery) => $attendanceQuery->whereRaw('1 = 0')
                    );
                },
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nestedQuery) use ($search): void {
                    $searchTerm = '%'.mb_strtolower($search).'%';
                    $nestedQuery->whereRaw('LOWER(name) LIKE ?', [$searchTerm])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$searchTerm]);
                });
            })
            ->when($statusFilter === 'present' || $statusFilter === 'late', function (Builder $query) use ($statusFilter, $schedule): void {
                $query->whereHas('applicant.attendances', function ($attendanceQuery) use ($statusFilter, $schedule): void {
                    $attendanceQuery->where('status', $statusFilter)
                        ->when($schedule, fn ($builder) => $builder->where('schedule_id', $schedule->id), fn ($builder) => $builder->whereRaw('1 = 0'));
                });
            })
            ->when($statusFilter === 'pending', function (Builder $query) use ($schedule): void {
                $query->whereDoesntHave('applicant.attendances', function ($attendanceQuery) use ($schedule): void {
                    $attendanceQuery->when($schedule, fn ($builder) => $builder->where('schedule_id', $schedule->id), fn ($builder) => $builder->whereRaw('1 = 0'));
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $pendingRequests = AttendanceRequest::with('applicant.internAccount')
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
        $pendingCorrections = AttendanceCorrection::with([
            'attendance.applicant.internAccount',
            'attendance.schedule',
        ])
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
        $pendingRequestCount = AttendanceRequest::where('status', 'pending')->count();
        $pendingCorrectionCount = AttendanceCorrection::where('status', 'pending')->count();

        return view('admin.dashboard', compact(
            'selectedDate',
            'statusFilter',
            'search',
            'schedule',
            'activeInternCount',
            'presentCount',
            'lateCount',
            'pendingCount',
            'interns',
            'pendingRequests',
            'pendingCorrections',
            'pendingRequestCount',
            'pendingCorrectionCount'
        ));
    }

    public function reviewAttendanceRequest(Request $request, AttendanceRequest $attendanceRequest)
    {
        return $this->saveReview(
            $request,
            $attendanceRequest,
            'Pengajuan izin'
        );
    }

    public function reviewAttendanceCorrection(Request $request, AttendanceCorrection $attendanceCorrection)
    {
        return $this->saveReview(
            $request,
            $attendanceCorrection,
            'Koreksi presensi'
        );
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
                    'check_in_at' => $item->requested_check_in ?? $item->attendance->check_in_at,
                    'check_out_at' => $item->requested_check_out ?? $item->attendance->check_out_at,
                ];

                if ($item->requested_check_in && $attendance->schedule) {
                    $deadline = Carbon::parse(
                        $attendance->schedule->schedule_date->toDateString()
                        .' '.$attendance->schedule->start_time
                    )->addMinutes($attendance->schedule->late_tolerance);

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
