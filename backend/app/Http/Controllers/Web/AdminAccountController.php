<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function index(): View
    {
        return view('admins.index', ['admins' => User::whereHas('role', fn ($query) => $query->where('code', 'admin'))
            ->orderBy('name')->paginate(15)]);
    }

    public function create(): View { return view('admins.form', ['admin' => null]); }

    public function edit(User $admin): View
    {
        $this->ensureAdmin($admin);
        return view('admins.form', compact('admin'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $admin = User::create([
            'role_id' => Role::where('code', 'admin')->firstOrFail()->id,
            'name' => $data['name'], 'username' => strtolower($data['username']),
            'email' => strtolower($data['email']), 'password' => $data['password'], 'is_active' => true,
        ]);
        AuditService::record('admin.create', $admin);
        return redirect()->route('admins.index')->with('success', 'Akun Admin dibuat.');
    }

    public function update(Request $request, User $admin): RedirectResponse
    {
        $this->ensureAdmin($admin);
        $data = $this->validated($request, $admin);
        $before = $admin->getAttributes();
        $changes = ['name' => $data['name'], 'username' => strtolower($data['username']),
            'email' => strtolower($data['email'])];
        if (! empty($data['password'])) {
            $changes['password'] = $data['password'];
            $admin->tokens()->delete();
        }
        $admin->update($changes);
        AuditService::record('admin.update', $admin, $before);
        return redirect()->route('admins.index')->with('success', 'Akun Admin diperbarui.');
    }

    public function toggle(User $admin): RedirectResponse
    {
        $this->ensureAdmin($admin);
        $before = $admin->getAttributes();
        $admin->update(['is_active' => ! $admin->is_active]);
        if (! $admin->is_active) { $admin->tokens()->delete(); }
        AuditService::record('admin.toggle', $admin, $before);
        return back()->with('success', 'Status Admin diperbarui.');
    }

    public function destroy(User $admin): RedirectResponse
    {
        $this->ensureAdmin($admin);
        $before = $admin->getAttributes();
        $admin->tokens()->delete();
        AuditService::record('admin.delete', $admin, $before);
        $admin->delete();

        return redirect()->route('admins.index')->with('success', 'Akun Admin dihapus.');
    }

    private function validated(Request $request, ?User $admin = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'regex:/^[a-zA-Z0-9._-]{3,64}$/', Rule::unique('users')->ignore($admin?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($admin?->id)],
            'password' => [$admin ? 'nullable' : 'required', 'confirmed', Password::min(12)],
        ]);
    }

    private function ensureAdmin(User $admin): void
    {
        abort_unless($admin->role?->code === 'admin', 404);
    }
}
