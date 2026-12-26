<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
        ]);

        $user = User::with(['role', 'employee'])
            ->where('username', Str::lower(trim($data['username'])))
            ->first();

        if (! $user || ! $user->is_active || $user->role?->code !== 'employee'
            || ! $user->employee?->is_active || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Username atau password tidak sesuai.'], 401);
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
