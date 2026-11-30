<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\AttendanceSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        // Siapkan variabel attendance
        $attendance = null;

        // Ambil data presensi peserta jika jadwal tersedia
        if ($schedule) {
            $attendance = Attendance::where(
                'internship_applicant_id',
                $intern->applicant_id
            )
                ->where('schedule_id', $schedule->id)
                ->first();
        }

        $intern->loadMissing('applicant.internshipRequest');
        $internshipRequest = $intern->applicant?->internshipRequest;
        $daysRemaining = $internshipRequest?->end_date
            ? max(0, (int) today()->diffInDays($internshipRequest->end_date, false))
            : null;

        $attendanceHistoryQuery = Attendance::where('internship_applicant_id', $intern->applicant_id);
        $attendanceSummary = (clone $attendanceHistoryQuery)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as on_time, SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late")
            ->first();
        $onTimeAttendance = (int) ($attendanceSummary->on_time ?? 0);
        $lateAttendance = (int) ($attendanceSummary->late ?? 0);
        $latestAttendance = (clone $attendanceHistoryQuery)
            ->with('schedule')
            ->orderByDesc('check_in_at')
            ->first();
        $isCheckoutTime = now()->format('H:i') >= '15:00';
        $permissionToday = $this->getPermissionRequestForToday($intern->applicant_id);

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

        $schedule = $this->getTodaySchedule();

        $attendance = $schedule
            ? Attendance::where('internship_applicant_id', $intern->applicant_id)
                ->where('schedule_id', $schedule->id)
                ->first()
            : null;

        $isCheckoutTime = now()->format('H:i') >= '15:00';
        $permissionToday = $this->getPermissionRequestForToday($intern->applicant_id);
        $attendanceQuery = Attendance::with('schedule')
            ->where('internship_applicant_id', $intern->applicant_id);
        $attendanceSummary = (clone $attendanceQuery)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as on_time, SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late")
            ->first();
        $totalAttendance = (int) ($attendanceSummary->total ?? 0);
        $onTimeAttendance = (int) ($attendanceSummary->on_time ?? 0);
        $lateAttendance = (int) ($attendanceSummary->late ?? 0);
        $onTimeDeparture = (clone $attendanceQuery)
            ->whereNotNull('check_out_at')
            ->whereTime('check_out_at', '>=', '15:00:00')
            ->count();
        $approvedLeaveRequests = AttendanceRequest::where(
            'internship_applicant_id',
            $intern->applicant_id
        )
            ->where('status', 'approved')
            ->orderByDesc('start_date')
            ->get();
        $attendances = $attendanceQuery
            ->orderByDesc('check_in_at')
            ->simplePaginate(10);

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
            'approvedLeaveRequests'
        ));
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
    private function getEligibilityError($intern): ?string
    {
        // Ambil data applicant dan pengajuan magang
        $intern->loadMissing('applicant.internshipRequest');

        $applicant = $intern->applicant;
        $internshipRequest = $applicant?->internshipRequest;

        // Pastikan data pengajuan tersedia
        if (!$internshipRequest) {
            return 'Data pengajuan magang tidak ditemukan.';
        }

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
        $todaySchedule = AttendanceSchedule::whereDate('schedule_date', $date)
            ->first();

        if ($todaySchedule) {
            return $todaySchedule->is_active ? $todaySchedule : null;
        }

        $templates = AttendanceSchedule::where('is_active', true)
            ->whereDate('schedule_date', '<', $date)
            ->orderByDesc('schedule_date')
            ->get();

        // Pertahankan pola hari yang sama bila tersedia. Jika magang aktif
        // dimulai sebelum hari tersebut pernah dijadwalkan, gunakan
        // konfigurasi jadwal aktif terbaru sebagai pola awal.
        $template = $templates->first(fn (AttendanceSchedule $schedule): bool =>
            $schedule->schedule_date->dayOfWeek === $date->dayOfWeek
        ) ?? $templates->first();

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
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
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
