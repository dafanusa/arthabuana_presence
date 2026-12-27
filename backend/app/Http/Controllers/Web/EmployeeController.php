<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\OfficeLocation;
use App\Models\Position;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['user', 'department', 'position'])
            ->when($request->q, fn ($query) => $query->whereHas('user', fn ($users) => $users->where('name', 'like', '%'.$request->q.'%')))
            ->when($request->department_id, fn ($query) => $query->where('department_id', $request->department_id))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('employees.index', ['employees' => $employees,
            'departments' => Department::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return $this->form();
    }

    public function edit(Employee $employee): View
    {
        return $this->form($employee->load('user'));
    }

    public function show(Employee $employee): View
    {
        return view('employees.show', ['employee' => $employee->load([
            'user.employeeDevice', 'department', 'position', 'schedules.workSchedule.officeLocations', 'schedules.officeLocation',
        ]), 'schedules' => WorkSchedule::where('is_active', true)->orderBy('name')->get(),
            'offices' => OfficeLocation::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data = $this->withDefaultAssignments($data);
        $this->checkPosition($data);

        $employee = DB::transaction(function () use ($data, $request) {
            $role = Role::where('code', 'employee')->firstOrFail();
            $user = User::create([
                'role_id' => $role->id, 'username' => strtolower($data['username']),
                'name' => $data['name'], 'email' => strtolower($data['email']),
                'password' => $data['password'], 'is_active' => true,
            ]);
            $employee = Employee::create([
                'user_id' => $user->id, 'employee_code' => $data['employee_code'],
                'department_id' => $data['department_id'], 'position_id' => $data['position_id'],
                'primary_office_location_id' => $data['office_location_id'], 'phone' => $data['phone'] ?? null,
                'hired_on' => $data['hired_on'] ?? null, 'is_active' => true,
                'photo_path' => $request->file('photo')?->store('employees', 'public'),
            ]);
            EmployeeSchedule::create([
                'employee_id' => $employee->id, 'work_schedule_id' => $data['work_schedule_id'],
                'office_location_id' => $data['office_location_id'], 'effective_from' => $data['effective_from'],
                'employee_name_snapshot' => $user->name, 'employee_code_snapshot' => $employee->employee_code,
                'department_snapshot' => $employee->department?->name ?: 'Data tidak tersedia',
            ]);
            AuditService::record('employee.create', $employee);
            return $employee;
        });

        return redirect()->route('employees.show', $employee)->with('success', 'Karyawan berhasil dibuat.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request, $employee);
        $this->checkPosition($data);

        DB::transaction(function () use ($request, $employee, $data) {
            $before = $employee->getAttributes();
            $userData = ['username' => strtolower($data['username']), 'name' => $data['name'],
                'email' => strtolower($data['email'])];
            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
                $employee->user->tokens()->delete();
            }
            $employee->user->update($userData);
            $employee->update([
                'employee_code' => $data['employee_code'], 'department_id' => $data['department_id'],
                'position_id' => $data['position_id'], 'phone' => $data['phone'] ?? null,
                'hired_on' => $data['hired_on'] ?? null,
                'photo_path' => $request->file('photo')?->store('employees', 'public') ?? $employee->photo_path,
            ]);
            AuditService::record('employee.update', $employee, $before);
        });

        return redirect()->route('employees.show', $employee)->with('success', 'Data karyawan diperbarui.');
    }

    public function toggle(Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($employee) {
            $before = $employee->getAttributes();
            $active = ! $employee->is_active;
            $employee->update(['is_active' => $active]);
            $employee->user->update(['is_active' => $active]);
            if (! $active) {
                $employee->user->tokens()->delete();
            }
            AuditService::record('employee.toggle', $employee, $before);
        });
        return back()->with('success', 'Status karyawan diperbarui.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($employee) {
            $before = $employee->getAttributes();
            $employee->user?->tokens()->delete();
            AuditService::record('employee.delete', $employee, $before);
            $employee->delete();
            $employee->user?->delete();
        });

        return redirect()->route('employees.index')->with('success', 'Data karyawan dihapus.');
    }

    public function resetPassword(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        abort_unless($employee->user, 404, 'Akun karyawan tidak ditemukan.');
        $employee->user->update(['password' => $data['password']]);
        $employee->user->tokens()->delete();
        $employee->user->employeeDevice?->delete();
        AuditService::record('employee.password.reset', $employee);

        return back()->with('success', 'Password karyawan berhasil direset. Karyawan harus login kembali.');
    }

    public function resetDevice(Employee $employee): RedirectResponse
    {
        abort_unless($employee->user, 404, 'Akun karyawan tidak ditemukan.');
        $employee->user->tokens()->delete();
        $employee->user->employeeDevice?->delete();
        AuditService::record('employee.device.reset', $employee);

        return back()->with('success', 'Perangkat login berhasil direset. Karyawan dapat login dari perangkat baru.');
    }

    public function assign(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'work_schedule_id' => ['required', Rule::exists('work_schedules', 'id')->where('is_active', true)],
            'office_location_id' => ['required', Rule::exists('office_locations', 'id')->where('is_active', true)],
            'effective_from' => ['required', 'date', 'after_or_equal:today'],
        ]);

        DB::transaction(function () use ($employee, $data) {
            $future = $employee->schedules()->whereDate('effective_from', '>=', $data['effective_from'])->exists();
            if ($future) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'effective_from' => 'Sudah ada jadwal yang dimulai pada atau setelah tanggal ini.',
                ]);
            }
            $current = $employee->schedules()->whereDate('effective_from', '<', $data['effective_from'])
                ->latest('effective_from')->lockForUpdate()->first();
            if ($current && ($current->effective_until === null || $current->effective_until->toDateString() >= $data['effective_from'])) {
                $current->update(['effective_until' => \Carbon\CarbonImmutable::parse($data['effective_from'])->subDay()->toDateString()]);
            }
            $assignment = EmployeeSchedule::create([
                'employee_id' => $employee->id,
                'employee_name_snapshot' => $employee->user?->name ?: 'Karyawan sudah dihapus',
                'employee_code_snapshot' => $employee->employee_code,
                'department_snapshot' => $employee->department?->name ?: 'Data tidak tersedia',
            ] + $data);
            AuditService::record('employee.schedule.assign', $assignment);
        });
        return back()->with('success', 'Penugasan jadwal berhasil disimpan.');
    }

    private function form(?Employee $employee = null): View
    {
        return view('employees.form', ['employee' => $employee,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'positions' => Position::where('is_active', true)->orderBy('name')->get(),
            'offices' => OfficeLocation::where('is_active', true)->orderBy('name')->get(),
            'schedules' => WorkSchedule::where('is_active', true)->orderBy('name')->get(),
            'defaultScheduleId' => SystemSetting::defaultWorkScheduleId(),
            'defaultOfficeLocationId' => SystemSetting::defaultOfficeLocationId()]);
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'regex:/^[a-zA-Z0-9._-]{3,64}$/', Rule::unique('users')->ignore($employee?->user_id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($employee?->user_id)],
            'password' => [$employee ? 'nullable' : 'required', 'confirmed', Password::min(6)],
            'employee_code' => ['required', 'max:32', Rule::unique('employees')->ignore($employee?->id)],
            'department_id' => ['required', Rule::exists('departments', 'id')->where('is_active', true)],
            'position_id' => ['required', Rule::exists('positions', 'id')->where('is_active', true)],
            'phone' => ['nullable', 'string', 'max:32'], 'hired_on' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'work_schedule_id' => ['nullable', Rule::exists('work_schedules', 'id')->where('is_active', true)],
            'office_location_id' => ['nullable', Rule::exists('office_locations', 'id')->where('is_active', true)],
            'effective_from' => ['nullable', 'date'],
        ]);
    }

    private function withDefaultAssignments(array $data): array
    {
        $data['work_schedule_id'] = $data['work_schedule_id'] ?? SystemSetting::defaultWorkScheduleId();
        $data['office_location_id'] = $data['office_location_id'] ?? SystemSetting::defaultOfficeLocationId();
        $data['effective_from'] = $data['effective_from'] ?? now('Asia/Jayapura')->toDateString();

        if (! $data['work_schedule_id'] || ! WorkSchedule::whereKey($data['work_schedule_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['work_schedule_id' => 'Atur jadwal kerja default terlebih dahulu.']);
        }
        if (! $data['office_location_id'] || ! OfficeLocation::whereKey($data['office_location_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['office_location_id' => 'Atur lokasi absen default terlebih dahulu.']);
        }

        return $data;
    }

    private function checkPosition(array $data): void
    {
        $position = Position::findOrFail($data['position_id']);
        if ($position->department_id && (int) $position->department_id !== (int) $data['department_id']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'position_id' => 'Jabatan tidak sesuai dengan lokasi kerja.',
            ]);
        }
    }
}
