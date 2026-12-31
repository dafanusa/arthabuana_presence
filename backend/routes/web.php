<?php

use App\Http\Controllers\Auth\WebLoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Web\AdminAccountController;
use App\Http\Controllers\Web\AttendanceWebController;
use App\Http\Controllers\Web\EmployeeController;
use App\Http\Controllers\Web\LeaveReviewController;
use App\Http\Controllers\Web\MasterDataController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SystemSettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebLoginController::class, 'show'])->name('login');
    Route::post('/login', [WebLoginController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:3,10')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'role:admin,super_admin'])->group(function () {
    Route::get('/dashboard', [AttendanceWebController::class, 'dashboard'])->name('dashboard');
    Route::get('/attendance', [AttendanceWebController::class, 'attendance'])->name('attendance.index');
    Route::get('/attendance-corrections', [\App\Http\Controllers\Web\AttendanceCorrectionController::class, 'index'])->name('attendance-corrections.index');
    Route::post('/attendance-corrections/{correction}/review', [\App\Http\Controllers\Web\AttendanceCorrectionController::class, 'review'])->name('attendance-corrections.review');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employee-registrations', [\App\Http\Controllers\Web\EmployeeRegistrationController::class, 'index'])->name('employee-registrations.index');
    Route::post('/employee-registrations/bulk-approve', [\App\Http\Controllers\Web\EmployeeRegistrationController::class, 'bulkApprove'])->name('employee-registrations.bulk-approve');
    Route::post('/employee-registrations/bulk-delete', [\App\Http\Controllers\Web\EmployeeRegistrationController::class, 'bulkDelete'])->name('employee-registrations.bulk-delete');
    Route::get('/employee-registrations/bulk-approve', fn () => redirect()->route('employee-registrations.index')->withErrors(['registration' => 'Gunakan tombol Setujui yang dipilih dari halaman pendaftaran.']));
    Route::get('/employee-registrations/bulk-delete', fn () => redirect()->route('employee-registrations.index')->withErrors(['registration' => 'Gunakan tombol Hapus yang dipilih dari halaman pendaftaran.']));
    Route::get('/employee-registrations/{registration}', [\App\Http\Controllers\Web\EmployeeRegistrationController::class, 'show'])->name('employee-registrations.show');
    Route::post('/employee-registrations/{registration}/approve', [\App\Http\Controllers\Web\EmployeeRegistrationController::class, 'approve'])->name('employee-registrations.approve');
    Route::post('/employee-registrations/{registration}/reject', [\App\Http\Controllers\Web\EmployeeRegistrationController::class, 'reject'])->name('employee-registrations.reject');
    Route::get('/employee-registrations/{registration}/approve', fn (\App\Models\EmployeeRegistrationRequest $registration) => redirect()->route('employee-registrations.show', $registration)->withErrors(['registration' => 'Persetujuan harus dikirim dari tombol form, bukan dibuka langsung dari URL.']));
    Route::get('/employee-registrations/{registration}/reject', fn (\App\Models\EmployeeRegistrationRequest $registration) => redirect()->route('employee-registrations.show', $registration)->withErrors(['registration' => 'Penolakan harus dikirim dari tombol form, bukan dibuka langsung dari URL.']));
    Route::get('/employees/create', [EmployeeController::class, 'create'])->middleware('role:super_admin')->name('employees.create');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/leaves', [LeaveReviewController::class, 'index'])->name('leaves.index');
    Route::get('/leaves/{leaveRequest}/edit', [LeaveReviewController::class, 'edit'])->name('leaves.edit');
    Route::post('/leaves/{leaveRequest}/review', [LeaveReviewController::class, 'review'])->name('leaves.review');
    Route::put('/leaves/{leaveRequest}', [LeaveReviewController::class, 'update'])->name('leaves.update');
    Route::post('/leaves/{leaveRequest}/cancel', [LeaveReviewController::class, 'cancel'])->name('leaves.cancel');
    Route::get('/leaves/{leaveRequest}/attachment', [LeaveReviewController::class, 'attachment'])->name('leaves.attachment');
    Route::post('/logout', [WebLoginController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/toggle', [EmployeeController::class, 'toggle'])->name('employees.toggle');
    Route::post('/employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])->name('employees.reset-password');
    Route::post('/employees/{employee}/reset-device', [EmployeeController::class, 'resetDevice'])->name('employees.reset-device');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    Route::post('/employees/{employee}/schedules', [EmployeeController::class, 'assign'])->name('employees.assign');
    Route::get('/admins', [AdminAccountController::class, 'index'])->name('admins.index');
    Route::get('/admins/create', [AdminAccountController::class, 'create'])->name('admins.create');
    Route::post('/admins', [AdminAccountController::class, 'store'])->name('admins.store');
    Route::get('/admins/{admin}/edit', [AdminAccountController::class, 'edit'])->name('admins.edit');
    Route::put('/admins/{admin}', [AdminAccountController::class, 'update'])->name('admins.update');
    Route::post('/admins/{admin}/toggle', [AdminAccountController::class, 'toggle'])->name('admins.toggle');
    Route::delete('/admins/{admin}', [AdminAccountController::class, 'destroy'])->name('admins.destroy');
    Route::get('/audit', [AttendanceWebController::class, 'audit'])->name('audit.index');
    Route::get('/settings', [SystemSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SystemSettingsController::class, 'update'])->name('settings.update');
    Route::get('/master/{resource}', [MasterDataController::class, 'index'])->name('master.index');
    Route::get('/master/{resource}/create', [MasterDataController::class, 'create'])->name('master.create');
    Route::post('/master/office-locations/resolve', [MasterDataController::class, 'resolveMapCoordinates'])->name('master.office-locations.resolve');
    Route::post('/master/{resource}', [MasterDataController::class, 'store'])->name('master.store');
    Route::get('/master/{resource}/{id}/edit', [MasterDataController::class, 'edit'])->name('master.edit');
    Route::put('/master/{resource}/{id}', [MasterDataController::class, 'update'])->name('master.update');
    Route::post('/master/{resource}/{id}/toggle', [MasterDataController::class, 'toggle'])->name('master.toggle');
    Route::delete('/master/{resource}/{id}', [MasterDataController::class, 'destroy'])->name('master.destroy');
});
