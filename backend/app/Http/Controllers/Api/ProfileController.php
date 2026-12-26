<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->profileData($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user()->load('employee');
        abort_unless($user->employee, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $oldPhoto = $user->employee->photo_path;
        $newPhoto = null;

        DB::transaction(function () use ($request, $user, $data, &$newPhoto) {
            $user->update([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
            ]);

            if ($request->hasFile('photo')) {
                $newPhoto = $request->file('photo')->store('employees', 'public');
            }

            $employeeChanges = ['phone' => $data['phone'] ?? null];
            if ($newPhoto !== null) {
                $employeeChanges['photo_path'] = $newPhoto;
            }
            $user->employee->update($employeeChanges);
        });

        if ($newPhoto && $oldPhoto && $oldPhoto !== $newPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        $user->refresh();

        return response()->json($this->profileData($user));
    }

    private function profileData($user): array
    {
        $user->load('employee.department', 'employee.position', 'employee.primaryOfficeLocation');
        $employee = $user->employee;

        return [
            'name' => $user->name, 'username' => $user->username, 'email' => $user->email,
            'employee_code' => $employee->employee_code, 'phone' => $employee->phone,
            'department' => $employee->department?->name, 'position' => $employee->position?->name,
            'office' => $employee->primaryOfficeLocation?->name,
            'photo_url' => $employee->photo_path ? asset('storage/'.$employee->photo_path) : null,
            'photo_path' => $employee->photo_path ? '/storage/'.$employee->photo_path : null,
        ];
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json(Notification::where('user_id', $request->user()->id)
            ->latest()->paginate(20));
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            return response()->json(['message' => 'Password saat ini tidak sesuai.'], 422);
        }

        $request->user()->update(['password' => $data['password']]);
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Password berhasil diubah. Silakan login kembali.']);
    }

    public function readNotification(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->update(['read_at' => now()]);
        return response()->json(['message' => 'Notifikasi ditandai dibaca.']);
    }
}
