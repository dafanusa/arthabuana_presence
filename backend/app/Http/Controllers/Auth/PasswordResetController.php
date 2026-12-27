<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $email = strtolower(trim($request->email));
        $account = User::with('role')->where('email', $email)->first();

        if ($account?->role?->code === 'employee') {
            return back()->withErrors(['email' => 'Password karyawan hanya dapat direset oleh admin.']);
        }

        Password::sendResetLink(['email' => $email]);

        return back()->with('status', 'Jika email terdaftar, tautan untuk mengatur ulang password telah dikirim.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
            'minimumLength' => 12,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $email = strtolower(trim((string) $request->input('email')));
        $account = User::with('role')->where('email', $email)->first();

        if ($account?->role?->code === 'employee') {
            return back()->withErrors(['email' => 'Password karyawan hanya dapat direset oleh admin.']);
        }

        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
                $user->tokens()->delete();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Tautan reset password tidak valid atau sudah kedaluwarsa.']);
        }

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }
}
