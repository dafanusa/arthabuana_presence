<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:3,10');
Route::get('/register/options', [RegistrationController::class, 'options'])->middleware('throttle:30,1');
Route::post('/forgot-password', function (\Illuminate\Http\Request $request) {
    return response()->json([
        'message' => 'Silakan hubungi admin untuk mengganti password akun karyawan.',
    ], 403);
})->middleware('throttle:3,10');

Route::middleware(['auth:sanctum', 'role:employee'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [AttendanceController::class, 'dashboard']);
    Route::get('/history', [AttendanceController::class, 'history']);
    Route::get('/attendance-corrections', [\App\Http\Controllers\Api\AttendanceCorrectionController::class, 'index']);
    Route::post('/attendance-corrections', [\App\Http\Controllers\Api\AttendanceCorrectionController::class, 'store'])->middleware('throttle:5,1');
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->middleware('throttle:10,1');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->middleware('throttle:10,1');
    Route::post('/attendance/location-eligibility', [AttendanceController::class, 'locationEligibility'])->middleware('throttle:30,1');
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:5,10');
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/leaves/{leaveRequest}/attachment', [LeaveController::class, 'attachment']);
    Route::get('/notifications', [ProfileController::class, 'notifications']);
    Route::post('/notifications/{notification}/read', [ProfileController::class, 'readNotification']);
    Route::post('/device-tokens', [\App\Http\Controllers\Api\DeviceTokenController::class, 'store']);
    Route::delete('/device-tokens', [\App\Http\Controllers\Api\DeviceTokenController::class, 'destroy']);
});
