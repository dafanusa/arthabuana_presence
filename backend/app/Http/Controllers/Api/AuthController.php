<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDevice;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'device_id' => ['required', 'string', 'max:128'],
        ]);

        $user = User::with(['role', 'employee'])
            ->where('username', Str::lower(trim($data['username'])))
            ->first();

        if (! $user || ! $user->is_active || $user->role?->code !== 'employee'
            || ! $user->employee?->is_active || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Username atau password tidak sesuai.'], 401);
        }

        $device = EmployeeDevice::where('user_id', $user->id)->first();
        if ($device && $device->device_id !== $data['device_id']) {
            return response()->json([
                'message' => 'Akun ini sudah terdaftar di perangkat lain. Hubungi admin untuk mereset perangkat login.',
            ], 409);
        }
        $deviceUsedByAnotherAccount = EmployeeDevice::where('device_id', $data['device_id'])
            ->where('user_id', '!=', $user->id)
            ->exists();
        if ($deviceUsedByAnotherAccount) {
            return response()->json([
                'message' => 'Perangkat ini sudah terdaftar untuk akun karyawan lain. Hubungi admin untuk mengatur ulang perangkat login.',
            ], 409);
        }
        if (! $device) {
            EmployeeDevice::create([
                'user_id' => $user->id,
                'device_id' => $data['device_id'],
                'device_name' => $data['device_name'],
                'biometric_type' => 'device-biometric',
                'last_seen_at' => now(),
            ]);
        } else {
            $device->update(['device_name' => $data['device_name'], 'last_seen_at' => now()]);
        }

        $token = $user->createToken($data['device_name'], ['employee'], now()->addDays(30));
        $this->audit($user, 'auth.api.login', $request);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => ['id' => $user->id, 'name' => $user->name, 'employee_code' => $user->employee->employee_code],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['employee', 'role']);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'employee_code' => $user->employee->employee_code,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();
        $this->audit($user, 'auth.api.logout', $request);

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    private function audit(User $user, string $action, Request $request): void
    {
        DB::table('audit_logs')->insert([
            'actor_user_id' => $user->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
