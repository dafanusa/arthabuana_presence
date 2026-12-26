<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'role:employee'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [AttendanceController::class, 'dashboard']);
    Route::get('/history', [AttendanceController::class, 'history']);
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->middleware('throttle:10,1');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->middleware('throttle:10,1');
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/leaves/{leaveRequest}/attachment', [LeaveController::class, 'attachment']);
    Route::get('/notifications', [ProfileController::class, 'notifications']);
    Route::post('/notifications/{notification}/read', [ProfileController::class, 'readNotification']);
});
