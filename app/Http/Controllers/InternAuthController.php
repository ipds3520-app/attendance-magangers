<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\AttendanceSchedule;
use App\Models\InternshipApplicant;
use App\Models\InternshipRequest;
use App\Models\UserIntern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InternAuthController extends Controller
{
    // Menampilkan halaman login peserta
    public function showLogin()
    {
        if (Auth::guard('intern')->check()) {
            return redirect()->route('intern.dashboard');
        }

        return view('intern.login');
    }

    // Memproses login peserta
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::guard('intern')->attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password yang kamu masukkan salah.',
            ]);
        }

        $request->session()->regenerate();

        $intern = Auth::guard('intern')->user();

        // Periksa kelayakan peserta
        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            Auth::guard('intern')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        return redirect()->route('intern.dashboard');
    }

    // Dashboard peserta
    public function dashboard(Request $request)
    {
        $intern = Auth::guard('intern')->user();

        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            Auth::guard('intern')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        // Ambil jadwal presensi hari ini
        $schedule = $this->getTodaySchedule();

        $intern->loadMissing('applicant.internshipRequest');
        $internshipRequest = $intern->applicant?->internshipRequest;
        $daysRemaining = $internshipRequest?->end_date
            ? max(0, (int) today()->diffInDays($internshipRequest->end_date, false))
            : null;

        $attendanceSummary = Attendance::where('internship_applicant_id', $intern->applicant_id)
            ->selectRaw(
                "COUNT(*) as total,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as on_time,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as late,
                MAX(CASE WHEN schedule_id = ? THEN id END) as current_attendance_id,
                MAX(CASE WHEN schedule_id = ? THEN check_in_at END) as current_check_in_at,
                MAX(CASE WHEN schedule_id = ? THEN check_out_at END) as current_check_out_at,
                MAX(CASE WHEN schedule_id = ? THEN status END) as current_status",
                ['present', 'late', $schedule?->id, $schedule?->id, $schedule?->id, $schedule?->id]
            )
            ->selectSub(
                AttendanceRequest::query()
                    ->where('internship_applicant_id', $intern->applicant_id)
                    ->where('request_type', 'permission')
                    ->whereIn('status', ['pending', 'approved'])
                    ->where('start_date', '<=', today()->toDateString())
                    ->where('end_date', '>=', today()->toDateString())
                    ->latest('created_at')
                    ->limit(1)
                    ->select('status'),
                'permission_today_status'
            )
            ->first();
        $onTimeAttendance = (int) ($attendanceSummary->on_time ?? 0);
        $lateAttendance = (int) ($attendanceSummary->late ?? 0);
        $attendance = $attendanceSummary->current_attendance_id
            ? new Attendance([
                'check_in_at' => $attendanceSummary->current_check_in_at,
                'check_out_at' => $attendanceSummary->current_check_out_at,
                'status' => $attendanceSummary->current_status,
            ])
            : null;
        $permissionToday = $attendanceSummary->permission_today_status
            ? new AttendanceRequest(['status' => $attendanceSummary->permission_today_status])
            : null;
        $latestAttendance = Attendance::query()
            ->join('attendance_schedules as latest_schedule', 'latest_schedule.id', '=', 'attendances.schedule_id')
            ->where('attendances.internship_applicant_id', $intern->applicant_id)
            ->select('attendances.*', 'latest_schedule.schedule_date as latest_schedule_date')
            ->orderByDesc('check_in_at')
            ->first();
        if ($latestAttendance) {
            $latestSchedule = (new AttendanceSchedule())->newFromBuilder([
                'schedule_date' => $latestAttendance->latest_schedule_date,
            ]);
            $latestAttendance->setRelation('schedule', $latestSchedule);
        }
        $isCheckoutTime = now()->format('H:i') >= '15:00';

        // Kirim data ke dashboard
        return view('intern.dashboard', compact(
            'intern',
            'schedule',
            'attendance',
            'internshipRequest',
            'daysRemaining',
            'onTimeAttendance',
            'lateAttendance',
            'latestAttendance',
            'isCheckoutTime',
            'permissionToday'
        ));
    }

    // Menampilkan riwayat presensi peserta yang sedang login
    public function attendanceHistory()
    {
        return redirect()->to(route('intern.schedule') . '#attendance-history');
    }

    // Menampilkan jadwal dan presensi hari ini
    public function schedule(Request $request)
    {
        $intern = Auth::guard('intern')->user();
        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            Auth::guard('intern')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        $historyFilters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,on_time,departure_on_time,permission,late'],
        ]);
        $month = $historyFilters['month'] ?? today()->format('Y-m');
        $monthDate = Carbon::createFromFormat('Y-m-d', $month.'-01');
        $monthStart = $monthDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $monthDate->copy()->endOfMonth()->toDateString();
        $search = trim($historyFilters['q'] ?? '');
        $statusFilter = $historyFilters['status'] ?? 'all';
        $schedule = $this->getTodaySchedule();

        $isCheckoutTime = now()->format('H:i') >= '15:00';
        $attendanceQuery = Attendance::where('internship_applicant_id', $intern->applicant_id);
        $attendanceSummary = (clone $attendanceQuery)
            ->selectRaw(
                "COUNT(*) as total,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as on_time,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as late,
                COALESCE(SUM(CASE WHEN check_out_at IS NOT NULL AND CAST(check_out_at AT TIME ZONE ? AS time) >= CAST(? AS time) THEN 1 ELSE 0 END), 0) as on_time_departure,
                MAX(CASE WHEN schedule_id = ? THEN id END) as current_attendance_id,
                MAX(CASE WHEN schedule_id = ? THEN check_in_at END) as current_check_in_at,
                MAX(CASE WHEN schedule_id = ? THEN check_out_at END) as current_check_out_at,
                MAX(CASE WHEN schedule_id = ? THEN status END) as current_status",
                ['present', 'late', config('app.timezone'), '15:00:00', $schedule?->id, $schedule?->id, $schedule?->id, $schedule?->id]
            )
            ->selectSub(
                AttendanceRequest::query()
                    ->where('internship_applicant_id', $intern->applicant_id)
                    ->where('status', 'approved')
                    ->selectRaw('COUNT(*)'),
                'approved_leave_count'
            )
            ->selectSub(
                AttendanceRequest::query()
                    ->where('internship_applicant_id', $intern->applicant_id)
                    ->where('request_type', 'permission')
                    ->whereIn('status', ['pending', 'approved'])
                    ->where('start_date', '<=', today()->toDateString())
                    ->where('end_date', '>=', today()->toDateString())
                    ->latest('created_at')
                    ->limit(1)
                    ->select('status'),
                'permission_today_status'
            )
            ->first();
        $totalAttendance = (int) ($attendanceSummary->total ?? 0);
        $onTimeAttendance = (int) ($attendanceSummary->on_time ?? 0);
        $lateAttendance = (int) ($attendanceSummary->late ?? 0);
        $onTimeDeparture = (int) ($attendanceSummary->on_time_departure ?? 0);
        $approvedLeaveRequestCount = (int) ($attendanceSummary->approved_leave_count ?? 0);
        $attendance = $attendanceSummary->current_attendance_id
            ? new Attendance([
                'check_in_at' => $attendanceSummary->current_check_in_at,
                'check_out_at' => $attendanceSummary->current_check_out_at,
                'status' => $attendanceSummary->current_status,
            ])
            : null;
        $permissionToday = $attendanceSummary->permission_today_status
            ? new AttendanceRequest(['status' => $attendanceSummary->permission_today_status])
            : null;
        $approvedLeaveRequests = AttendanceRequest::where(
            'internship_applicant_id',
            $intern->applicant_id
        )
            ->where('status', 'approved')
            ->where('start_date', '<=', $monthEnd)
            ->where('end_date', '>=', $monthStart)
            ->when(!in_array($statusFilter, ['all', 'permission'], true), function (Builder $query): void {
                $query->whereRaw('1 = 0');
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $nestedQuery) use ($term): void {
                    $nestedQuery->whereRaw("LOWER(COALESCE(reason, '')) LIKE ?", [$term])
                        ->orWhereRaw("LOWER(COALESCE(request_type, '')) LIKE ?", [$term])
                        ->orWhereRaw('CAST(start_date AS TEXT) LIKE ?', [$term])
                        ->orWhereRaw('CAST(end_date AS TEXT) LIKE ?', [$term]);
                });
            })
            ->orderByDesc('start_date')
            ->simplePaginate(10, ['id', 'request_type', 'start_date', 'end_date', 'reason', 'status'], 'leave_page')
            ->appends($request->query());
        $attendances = Attendance::query()
            ->leftJoin('attendance_schedules as schedules', 'attendances.schedule_id', '=', 'schedules.id')
            ->where('attendances.internship_applicant_id', $intern->applicant_id)
            ->whereBetween('schedules.schedule_date', [$monthStart, $monthEnd])
            ->select('attendances.*', 'schedules.schedule_name as joined_schedule_name', 'schedules.schedule_date as joined_schedule_date')
            ->when($statusFilter === 'permission', function (Builder $query): void {
                $query->whereRaw('1 = 0');
            })
            ->when($statusFilter === 'on_time', function (Builder $query): void {
                $query->where('attendances.status', 'present');
            })
            ->when($statusFilter === 'late', function (Builder $query): void {
                $query->where('attendances.status', 'late');
            })
            ->when($statusFilter === 'departure_on_time', function (Builder $query): void {
                $query->whereNotNull('attendances.check_out_at')
                    ->whereRaw("CAST(attendances.check_out_at AT TIME ZONE ? AS time) >= CAST(? AS time)", [config('app.timezone'), '15:00:00']);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $nestedQuery) use ($term): void {
                    $nestedQuery->whereRaw("LOWER(COALESCE(schedules.schedule_name, '')) LIKE ?", [$term])
                        ->orWhereRaw("LOWER(COALESCE(attendances.notes, '')) LIKE ?", [$term]);
                });
            })
            ->orderByDesc('attendances.check_in_at')
            ->simplePaginate(10)
            ->appends($request->query());

        return view('intern.schedule', compact(
            'intern',
            'schedule',
            'attendance',
            'isCheckoutTime',
            'permissionToday',
            'attendances',
            'totalAttendance',
            'onTimeAttendance',
            'lateAttendance',
            'onTimeDeparture',
            'approvedLeaveRequests',
            'approvedLeaveRequestCount',
            'search',
            'statusFilter'
        ) + ['month' => $month]);
    }

    public function exportAttendanceHistory(Request $request, string $format)
    {
        abort_unless(in_array($format, ['csv', 'excel', 'pdf'], true), 404);

        $intern = Auth::guard('intern')->user();
        $message = $this->getEligibilityError($intern);
        if ($message !== null) {
            return redirect()->route('intern.login')->withErrors(['email' => $message]);
        }

        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,on_time,departure_on_time,permission,late'],
        ]);
        $month = $filters['month'] ?? today()->format('Y-m');
        $monthDate = Carbon::createFromFormat('Y-m-d', $month.'-01');
        $startDate = $monthDate->copy()->startOfMonth()->toDateString();
        $endDate = $monthDate->copy()->endOfMonth()->toDateString();
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'all';

        $attendanceRows = DB::table('attendances as a')
            ->join('attendance_schedules as s', 's.id', '=', 'a.schedule_id')
            ->leftJoin('users_intern as ui', 'ui.applicant_id', '=', 'a.internship_applicant_id')
            ->where('a.internship_applicant_id', $intern->applicant_id)
            ->whereBetween('s.schedule_date', [$startDate, $endDate])
            ->select([
                's.schedule_date as record_date', DB::raw('NULL as date_end'), 'ui.name as intern_name',
                'ui.email as intern_email', 's.schedule_name as program', 'a.check_in_at as check_in',
                'a.check_out_at as check_out', 'a.status as status',
                DB::raw("CASE WHEN a.check_out_at IS NOT NULL AND CAST(a.check_out_at AT TIME ZONE '".str_replace("'", "''", config('app.timezone'))."' AS time) >= CAST('15:00:00' AS time) THEN 'on_time' ELSE NULL END as departure_status"),
                DB::raw('a.notes as search_note'),
            ]);
        $permissionRows = DB::table('attendance_requests as r')
            ->leftJoin('users_intern as ui', 'ui.applicant_id', '=', 'r.internship_applicant_id')
            ->where('r.internship_applicant_id', $intern->applicant_id)
            ->where('r.status', 'approved')
            ->whereIn('r.request_type', ['permission', 'izin', 'leave', 'sick'])
            ->where('r.start_date', '<=', $endDate)
            ->where('r.end_date', '>=', $startDate)
            ->select([
                'r.start_date as record_date', 'r.end_date as date_end', 'ui.name as intern_name',
                'ui.email as intern_email', DB::raw("CASE WHEN r.request_type = 'sick' THEN 'Sakit' ELSE 'Izin' END as program"), DB::raw('NULL as check_in'),
                DB::raw('NULL as check_out'), DB::raw("'permission' as status"), DB::raw('NULL as departure_status'), 'r.reason as search_note',
            ]);
        $historyQuery = DB::query()->fromSub($attendanceRows->unionAll($permissionRows), 'history')
            ->when($search !== '', function (QueryBuilder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (QueryBuilder $nestedQuery) use ($term): void {
                    $nestedQuery->whereRaw("LOWER(COALESCE(history.program, '')) LIKE ?", [$term])
                        ->orWhereRaw("LOWER(COALESCE(history.search_note, '')) LIKE ?", [$term])
                        ->orWhereRaw('CAST(history.record_date AS TEXT) LIKE ?', [$term])
                        ->orWhereRaw('CAST(history.date_end AS TEXT) LIKE ?', [$term]);
                });
            })
            ->when($status === 'permission', fn (QueryBuilder $query) => $query->where('history.status', 'permission'))
            ->when($status === 'late', fn (QueryBuilder $query) => $query->where('history.status', 'late'))
            ->when($status === 'on_time', fn (QueryBuilder $query) => $query->where('history.status', 'present'))
            ->when($status === 'departure_on_time', fn (QueryBuilder $query) => $query->where('history.departure_status', 'on_time'))
            ->orderByDesc('history.record_date');

        return match ($format) {
            'csv' => AttendanceHistoryExport::csv($historyQuery, $month, 'peserta'),
            'excel' => AttendanceHistoryExport::excel($historyQuery, $month, 'peserta'),
            'pdf' => view('intern.attendance-history-pdf', [
                'historyRows' => $historyQuery->get(), 'month' => $month, 'intern' => $intern,
            ]),
        };
    }

    // Menampilkan profil dan informasi program peserta
    public function profile(Request $request)
    {
        $intern = Auth::guard('intern')->user();
        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            Auth::guard('intern')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        $intern->loadMissing('applicant.internshipRequest');
        $internshipRequest = $intern->applicant?->internshipRequest;

        return view('intern.profile', compact('intern', 'internshipRequest'));
    }

    // Menampilkan form pengajuan izin dan daftar pengajuan peserta
    public function leaveRequests(Request $request)
    {
        $intern = Auth::guard('intern')->user();
        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            Auth::guard('intern')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        $requests = AttendanceRequest::where('internship_applicant_id', $intern->applicant_id)
            ->orderByDesc('created_at')
            ->simplePaginate(8);
        $internshipEndDate = $intern->applicant?->internshipRequest?->end_date?->toDateString();

        return view('intern.leave', compact('intern', 'requests', 'internshipEndDate'));
    }

    // Menyimpan pengajuan izin peserta
    public function submitLeaveRequest(Request $request)
    {
        $intern = Auth::guard('intern')->user();
        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            Auth::guard('intern')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        $validated = $request->validate([
            'request_type' => ['required', 'in:permission,sick'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $internshipEndDate = $intern->applicant?->internshipRequest?->end_date?->toDateString();
        if ($internshipEndDate && $validated['end_date'] > $internshipEndDate) {
            return back()
                ->withErrors(['end_date' => 'Tanggal izin tidak boleh melewati tanggal selesai program magangmu.'])
                ->withInput();
        }

        $overlappingRequestExists = AttendanceRequest::where(
            'internship_applicant_id',
            $intern->applicant_id
        )
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $validated['end_date'])
            ->whereDate('end_date', '>=', $validated['start_date'])
            ->exists();

        if ($overlappingRequestExists) {
            return back()
                ->withErrors(['start_date' => 'Sudah ada pengajuan izin yang menunggu atau disetujui pada rentang tanggal tersebut.'])
                ->withInput();
        }

        AttendanceRequest::create([
            'internship_applicant_id' => $intern->applicant_id,
            'request_type' => $validated['request_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => trim($validated['reason']),
            'status' => 'pending',
        ]);

        return redirect()
            ->route('intern.leave')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu ditinjau admin.');
    }


    // Memproses check-in peserta
    public function checkIn(Request $request)
    {
        $intern = Auth::guard('intern')->user();

        // Periksa kelayakan peserta
        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        if ($this->getPermissionRequestForToday($intern->applicant_id)) {
            return back()->with('error', 'Kamu memiliki pengajuan izin untuk hari ini, jadi presensi masuk dinonaktifkan.');
        }

        if (now()->format('H:i') >= '15:00') {
            return back()->with('error', 'Waktu presensi masuk sudah ditutup.');
        }

        // Validasi koordinat GPS
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Ambil jadwal aktif hari ini
        $schedule = $this->getTodaySchedule();

        if (!$schedule) {
            return back()->with('error', 'Jadwal presensi tidak tersedia.');
        }

        // Hitung jarak peserta dengan kantor
        $distance = $this->calculateDistance(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) $schedule->office_latitude,
            (float) $schedule->office_longitude
        );

        // Periksa radius lokasi
        if ($distance > $schedule->allowed_radius) {
            return back()->with(
                'error',
                'Kamu berada di luar radius presensi. Jarak kamu sekitar '
                . round($distance, 2) . ' meter.'
            );
        }

        // Periksa apakah peserta sudah check-in
        $existingAttendance = Attendance::where(
            'internship_applicant_id',
            $intern->applicant_id
        )
            ->where('schedule_id', $schedule->id)
            ->first();

        if ($existingAttendance) {
            return back()->with('error', 'Kamu sudah melakukan presensi masuk hari ini.');
        }

    // Tentukan status kehadiran
        $deadline = \Illuminate\Support\Carbon::parse(
            $schedule->schedule_date->toDateString()
            . ' ' . $schedule->start_time
        );

        $status = now()->greaterThan($deadline)
            ? 'late'
            : 'present';

    // Simpan data absensi
        Attendance::create([
            'internship_applicant_id' => $intern->applicant_id,
            'schedule_id' => $schedule->id,
            'check_in_at' => now(),
            'check_in_latitude' => $validated['latitude'],
            'check_in_longitude' => $validated['longitude'],
            'check_in_accuracy' => $validated['accuracy'] ?? null,
            'status' => $status,
        ]);

        return back()->with(
            'success',
            'Presensi masuk berhasil! Status: ' . ($status === 'late' ? 'terlambat.' : 'datang tepat waktu.')
        );
    }


    // Memproses check-out peserta
    public function checkOut(Request $request)
    {
        $intern = Auth::guard('intern')->user();

        // Periksa kelayakan peserta magang
        $message = $this->getEligibilityError($intern);

        if ($message !== null) {
            return redirect()
                ->route('intern.login')
                ->withErrors(['email' => $message]);
        }

        if ($this->getPermissionRequestForToday($intern->applicant_id)) {
            return back()->with('error', 'Kamu memiliki pengajuan izin untuk hari ini, jadi presensi pulang dinonaktifkan.');
        }

        if (now()->format('H:i') < '15:00') {
            return back()->with('error', 'Presensi pulang baru dapat dilakukan mulai pukul 15.00 WIB.');
        }

        // Validasi koordinat GPS
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Ambil jadwal aktif hari ini
        $schedule = $this->getTodaySchedule();

        if (!$schedule) {
            return back()->with(
                'error',
                'Jadwal presensi tidak tersedia.'
            );
        }

        // Cari data check-in peserta
        $attendance = Attendance::where(
            'internship_applicant_id',
            $intern->applicant_id
        )
            ->where('schedule_id', $schedule->id)
            ->first();

        if (!$attendance || !$attendance->check_in_at) {
            return back()->with(
                'error',
                'Kamu belum melakukan presensi masuk.'
            );
        }

        // Periksa apakah sudah check-out
        if ($attendance->check_out_at) {
            return back()->with(
                'error',
                'Kamu sudah melakukan presensi pulang.'
            );
        }

        // Hitung jarak peserta dengan kantor
        $distance = $this->calculateDistance(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) $schedule->office_latitude,
            (float) $schedule->office_longitude
        );

        // Periksa radius lokasi
        if ($distance > $schedule->allowed_radius) {
            return back()->with(
                'error',
                'Kamu berada di luar radius presensi. Jarak kamu sekitar '
                . round($distance, 2) . ' meter.'
            );
        }

        // Simpan data check-out
        $attendance->update([
            'check_out_at' => now(),
            'check_out_latitude' => $validated['latitude'],
            'check_out_longitude' => $validated['longitude'],
            'check_out_accuracy' => $validated['accuracy'] ?? null,
        ]);

        return back()->with(
            'success',
            'Presensi pulang berhasil! Sampai jumpa besok.'
        );
    }


    // Memeriksa kelayakan peserta magang
    private function getEligibilityError(UserIntern $intern): ?string
    {
        $application = DB::table('internship_applicants as applicants')
            ->join('internship_requests as requests', 'requests.id', '=', 'applicants.internship_request_id')
            ->where('applicants.id', $intern->applicant_id)
            ->select(
                'applicants.id as applicant_id',
                'applicants.internship_request_id',
                'requests.id as request_id',
                'requests.title as request_title',
                'requests.status as request_status',
                'requests.start_date as request_start_date',
                'requests.end_date as request_end_date'
            )
            ->first();

        if (!$application) {
            return 'Data pengajuan magang tidak ditemukan.';
        }

        $applicant = (new InternshipApplicant())->newFromBuilder([
            'id' => $application->applicant_id,
            'internship_request_id' => $application->internship_request_id,
        ]);
        $internshipRequest = (new InternshipRequest())->newFromBuilder([
            'id' => $application->request_id,
            'title' => $application->request_title,
            'status' => $application->request_status,
            'start_date' => $application->request_start_date,
            'end_date' => $application->request_end_date,
        ]);
        $applicant->setRelation('internshipRequest', $internshipRequest);
        $intern->setRelation('applicant', $applicant);

        // Periksa status pengajuan
        if ($internshipRequest->status !== 'approved') {
            return 'Pengajuan magang kamu belum disetujui.';
        }

        // Periksa periode magang
        $startDate = $internshipRequest->start_date?->toDateString();
        $endDate = $internshipRequest->end_date?->toDateString();

        if (!$startDate || !$endDate) {
            return 'Periode magang belum tersedia.';
        }

        $today = now()->toDateString();

        if ($today > $endDate) {
            return 'Masa magang kamu sudah berakhir.';
        }

        // Peserta memenuhi seluruh persyaratan
        return null;
    }

    /**
     * Ambil jadwal hari ini atau buat dari pola hari yang sama pada minggu
     * sebelumnya. Jadwal eksplisit yang dinonaktifkan tetap tidak digunakan.
     */
    private function getTodaySchedule(): ?AttendanceSchedule
    {
        $date = today();
        $todaySchedule = AttendanceSchedule::where('schedule_date', $date->toDateString())
            ->first();

        if ($todaySchedule) {
            return $todaySchedule->is_active ? $todaySchedule : null;
        }

        $weekdayExpression = match (DB::connection()->getDriverName()) {
            'pgsql' => 'EXTRACT(DOW FROM schedule_date)',
            'mysql' => 'DAYOFWEEK(schedule_date) - 1',
            'sqlite' => "CAST(strftime('%w', schedule_date) AS INTEGER)",
            default => null,
        };
        $templateQuery = AttendanceSchedule::where('is_active', true)
            ->where('schedule_date', '<', $date->toDateString())
            ->orderByDesc('schedule_date');
        $template = $weekdayExpression
            ? (clone $templateQuery)->whereRaw($weekdayExpression.' = ?', [$date->dayOfWeek])->first()
            : null;
        $template ??= $templateQuery->first();

        if (!$template) {
            return null;
        }

        return AttendanceSchedule::create([
            'schedule_name' => $template->schedule_name,
            'schedule_date' => $date->toDateString(),
            'start_time' => $template->start_time,
            'end_time' => $template->end_time,
            'late_tolerance' => $template->late_tolerance,
            'office_latitude' => $template->office_latitude,
            'office_longitude' => $template->office_longitude,
            'allowed_radius' => $template->allowed_radius,
            'is_active' => true,
        ]);
    }

    /** Cari pengajuan izin (bukan sakit) yang masih menunggu atau disetujui untuk hari ini. */
    private function getPermissionRequestForToday(int $applicantId): ?AttendanceRequest
    {
        $date = today()->toDateString();

        return AttendanceRequest::where('internship_applicant_id', $applicantId)
            ->where('request_type', 'permission')
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->latest('created_at')
            ->first();
    }

    // Menghitung jarak antara lokasi peserta dan kantor
    private function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371000; // meter

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1))
            * cos(deg2rad($lat2))
            * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    // Logout peserta
    public function logout(Request $request)
    {
        Auth::guard('intern')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('intern.login');
    }
}
