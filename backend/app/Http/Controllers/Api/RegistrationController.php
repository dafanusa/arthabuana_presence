<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeRegistrationRequest;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegistrationController extends Controller
{
    public function options(): JsonResponse
    {
        return response()->json([
            'departments' => Department::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'positions' => Position::where('is_active', true)->orderBy('name')->get(['id', 'name', 'department_id']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_code' => ['required', 'string', 'max:32'],
            'department_id' => ['required', 'exists:departments,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'username' => ['required', 'regex:/^[a-zA-Z0-9._-]{3,64}$/'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'device_token' => ['nullable', 'string', 'max:512'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $username = Str::lower(trim($data['username']));
        $email = Str::lower(trim($data['email']));
        $employeeCode = trim($data['employee_code']);
        $department = Department::whereKey($data['department_id'])->where('is_active', true)->first();
        $position = Position::whereKey($data['position_id'])->where('is_active', true)->first();

        if (! $department || ! $position || ($position->department_id && (int) $position->department_id !== (int) $department->id)) {
            return response()->json(['message' => 'Departemen dan jabatan tidak sesuai atau sudah tidak aktif.'], 422);
        }

        $alreadyUsed = User::withTrashed()->where('username', $username)->orWhere('email', $email)->exists()
            || Employee::withTrashed()->where('employee_code', $employeeCode)->exists()
            || EmployeeRegistrationRequest::where('status', 'pending')
                ->where(fn ($query) => $query->where('username', $username)->orWhere('email', $email)->orWhere('employee_code', $employeeCode))
                ->exists();
        if ($alreadyUsed) {
            return response()->json(['message' => 'Username, email, atau ID karyawan sudah digunakan atau sedang menunggu verifikasi.'], 422);
        }

        EmployeeRegistrationRequest::create([
            'name' => trim($data['name']), 'employee_code' => $employeeCode,
            'department_id' => $department->id, 'position_id' => $position->id,
            'username' => $username, 'email' => $email,
            'password' => Hash::make($data['password']), 'fcm_token' => $data['device_token'] ?? null, 'phone' => $data['phone'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Pendaftaran berhasil dikirim. Tunggu verifikasi admin sebelum login.'], 201);
    }
}
