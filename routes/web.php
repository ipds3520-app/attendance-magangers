<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InternAuthController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\PortalAuthController;

Route::get('/', function () {
    return redirect()->route('intern.login');
});

Route::get('/login', fn () => redirect()->route('intern.login'))
    ->name('login');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'))
        ->name('home');

    Route::get('/login', fn () => redirect()->route('intern.login'))
        ->name('login');

    Route::middleware(['auth:web', 'admin'])->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)
            ->name('dashboard');
        Route::get('/leave-requests', [AdminDashboardController::class, 'leaveRequests'])
            ->name('leave-requests');
        Route::get('/attendance-history/export/{format}', [AdminDashboardController::class, 'exportAttendanceHistory'])
            ->where('format', 'csv|excel|pdf')
            ->name('attendance-history.export');
        Route::get('/attendance-history', [AdminDashboardController::class, 'attendanceHistory'])
            ->name('attendance-history');
        Route::get('/active-interns', [AdminDashboardController::class, 'activeInterns'])
            ->name('active-interns');
        Route::patch('/attendance-requests/{attendanceRequest}', [AdminDashboardController::class, 'reviewAttendanceRequest'])
            ->name('attendance-requests.review');
        Route::patch('/attendance-corrections/{attendanceCorrection}', [AdminDashboardController::class, 'reviewAttendanceCorrection'])
            ->name('attendance-corrections.review');
        Route::post('/logout', [AdminAuthController::class, 'logout'])
            ->name('logout');
    });
});

Route::prefix('intern')->name('intern.')->group(function () {

    Route::middleware(['guest:web', 'guest:intern'])->group(function () {
        Route::get('/login', [InternAuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/login', [PortalAuthController::class, 'login'])
            ->name('login.process');
    });

    Route::middleware('auth:intern')->group(function () {
        Route::get('/dashboard', [InternAuthController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/schedule', [InternAuthController::class, 'schedule'])
            ->name('schedule');

        Route::get('/schedule/history/export/{format}', [InternAuthController::class, 'exportAttendanceHistory'])
            ->where('format', 'csv|excel|pdf')
            ->name('schedule.export');

        Route::get('/profile', [InternAuthController::class, 'profile'])
            ->name('profile');

        Route::get('/leave', [InternAuthController::class, 'leaveRequests'])
            ->name('leave');
        Route::post('/leave', [InternAuthController::class, 'submitLeaveRequest'])
            ->name('leave.submit');

        Route::get('/history', [InternAuthController::class, 'attendanceHistory'])
            ->name('attendance.history');

        Route::get('/attendance/history', fn () => redirect()->route('intern.attendance.history'));

        Route::post('/attendance/check-in', [InternAuthController::class, 'checkIn'])
            ->name('attendance.checkin');

        Route::post('/attendance/check-out', [InternAuthController::class, 'checkOut'])
            ->name('attendance.checkout');

        Route::post('/logout', [InternAuthController::class, 'logout'])
            ->name('logout');
    });

    

});
