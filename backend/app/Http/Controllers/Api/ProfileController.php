<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('employee.department', 'employee.position', 'employee.primaryOfficeLocation');
        $employee = $user->employee;

        return response()->json([
            'name' => $user->name, 'username' => $user->username, 'email' => $user->email,
            'employee_code' => $employee->employee_code, 'phone' => $employee->phone,
            'department' => $employee->department?->name, 'position' => $employee->position?->name,
            'office' => $employee->primaryOfficeLocation?->name,
            'photo_url' => $employee->photo_path ? asset('storage/'.$employee->photo_path) : null,
            'photo_path' => $employee->photo_path ? '/storage/'.$employee->photo_path : null,
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json(Notification::where('user_id', $request->user()->id)
            ->latest()->paginate(20));
    }

    public function readNotification(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->update(['read_at' => now()]);
        return response()->json(['message' => 'Notifikasi ditandai dibaca.']);
    }
}
