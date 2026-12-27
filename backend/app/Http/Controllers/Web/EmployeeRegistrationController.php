<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeRegistrationRequest;
use App\Models\EmployeeSchedule;
use App\Models\Notification;
use App\Models\OfficeLocation;
use App\Models\Position;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\WorkSchedule;
use App\Services\AuditService;
use App\Services\PushNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeRegistrationController extends Controller
{
    public function index(): View
    {
        return view('employee-registrations.index', [
            'requests' => EmployeeRegistrationRequest::with(['reviewer', 'department', 'position'])->latest()->paginate(15),
        ]);
    }

    public function show(EmployeeRegistrationRequest $registration): View
    {
        return view('employee-registrations.show', [
            'registration' => $registration->load(['reviewer', 'department', 'position']),
            'offices' => OfficeLocation::where('is_active', true)->orderBy('name')->get(),
            'schedules' => WorkSchedule::where('is_active', true)->orderBy('name')->get(),
            'defaultScheduleId' => SystemSetting::defaultWorkScheduleId(),
            'defaultOfficeLocationId' => SystemSetting::defaultOfficeLocationId(),
        ]);
    }

    public function bulkApprove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1'],
            'registration_ids.*' => ['integer', 'exists:employee_registration_requests,id'],
            'effective_from' => ['nullable', 'date'],
        ]);
        $data = $this->withDefaultAssignments($data);
        $approved = 0;
        $skipped = [];

        foreach (EmployeeRegistrationRequest::whereIn('id', $data['registration_ids'])->get() as $registration) {
            if ($registration->status !== 'pending') {
                $skipped[] = $registration->name.' (sudah '.$registration->status.')';
                continue;
            }

            try {
                $this->approveRegistration($registration, $data);
                $approved++;
            } catch (ValidationException|QueryException $exception) {
                $skipped[] = $registration->name.' (data akun sudah digunakan atau referensi tidak valid)';
            }
        }

        $message = $approved.' pendaftaran berhasil disetujui.';
        if ($skipped) {
            $message .= ' Dilewati: '.implode(', ', $skipped).'.';
        }

        return back()->with('success', $message);
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1'],
            'registration_ids.*' => ['integer', 'exists:employee_registration_requests,id'],
        ]);
        $deleted = 0;
        $skipped = [];

        foreach (EmployeeRegistrationRequest::whereIn('id', $data['registration_ids'])->get() as $registration) {
            if ($registration->status === 'pending') {
                $skipped[] = $registration->name.' (masih pending)';
                continue;
            }

            AuditService::record('employee.registration.delete', $registration, $registration->getAttributes());
            $registration->delete();
            $deleted++;
        }

        $message = $deleted.' riwayat pendaftaran berhasil dihapus.';
        if ($skipped) {
            $message .= ' Dilewati: '.implode(', ', $skipped).'.';
        }

        return back()->with('success', $message);
    }

    public function approve(Request $request, EmployeeRegistrationRequest $registration): RedirectResponse
    {
        $data = $request->validate(['effective_from' => ['nullable', 'date']]);
        $data = $this->withDefaultAssignments($data);

        try {
            $this->approveRegistration($registration, $data);
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23000') {
                return back()->withErrors(['registration' => 'Akun tidak dapat dibuat karena username, email, atau ID karyawan sudah terdaftar.']);
            }
            throw $exception;
        }

        return back()->with('success', 'Pendaftaran karyawan disetujui dan akun berhasil dibuat.');
    }

    private function approveRegistration(EmployeeRegistrationRequest $registration, array $data): User
    {
        $department = Department::whereKey($registration->department_id)->where('is_active', true)->first();
        $position = Position::whereKey($registration->position_id)->where('is_active', true)->first();
        if (! $department || ! $position || ($position->department_id && (int) $position->department_id !== (int) $department->id)) {
            throw ValidationException::withMessages(['registration' => 'Lokasi kerja atau jabatan yang dipilih sudah tidak aktif.']);
        }

        $user = DB::transaction(function () use ($registration, $data) {
            $registration = EmployeeRegistrationRequest::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            if ($registration->status !== 'pending') {
                throw ValidationException::withMessages(['registration' => 'Pendaftaran ini sudah diproses.']);
            }
            if (User::withTrashed()->where('username', $registration->username)->orWhere('email', $registration->email)->exists()
                || Employee::withTrashed()->where('employee_code', $registration->employee_code)->exists()) {
                throw ValidationException::withMessages([
                    'registration' => 'Username, email, atau ID karyawan sudah digunakan akun lain, termasuk data akun lama.',
                ]);
            }

            $role = Role::where('code', 'employee')->first();
            if (! $role) {
                throw ValidationException::withMessages([
                    'registration' => 'Role karyawan belum tersedia. Jalankan RoleSeeder terlebih dahulu.',
                ]);
            }
            $user = User::create([
                'role_id' => $role->id, 'username' => $registration->username,
                'name' => $registration->name, 'email' => $registration->email,
                'password' => $registration->password, 'is_active' => true,
            ]);
            $employee = Employee::create([
                'user_id' => $user->id, 'employee_code' => $registration->employee_code,
                'department_id' => $registration->department_id, 'position_id' => $registration->position_id,
                'primary_office_location_id' => $data['office_location_id'],
                'phone' => $registration->phone, 'hired_on' => $registration->hired_on, 'is_active' => true,
            ]);
            if ($registration->fcm_token) {
                UserDeviceToken::updateOrCreate(
                    ['token' => $registration->fcm_token],
                    ['user_id' => $user->id, 'platform' => 'android', 'last_seen_at' => now()],
                );
            }
            EmployeeSchedule::create([
                'employee_id' => $employee->id, 'work_schedule_id' => $data['work_schedule_id'],
                'office_location_id' => $data['office_location_id'], 'effective_from' => $data['effective_from'],
                'employee_name_snapshot' => $user->name, 'employee_code_snapshot' => $employee->employee_code,
                'department_snapshot' => $employee->department?->name ?: 'Data tidak tersedia',
            ]);

            $registration->update([
                'status' => 'approved', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'password' => null,
            ]);
            AuditService::record('employee.registration.approve', $employee);
            return $user;
        });

        $title = 'Pendaftaran disetujui';
        $body = 'Selamat, akun MyABP Anda sudah disetujui. Silakan login menggunakan username dan password saat mendaftar.';
        Notification::create(['user_id' => $user->id, 'type' => 'registration_approved', 'title' => $title, 'body' => $body]);
        app(PushNotificationService::class)->sendToUser($user, $title, $body, ['type' => 'registration_approved']);
        return $user;
    }

    public function reject(Request $request, EmployeeRegistrationRequest $registration): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['nullable', 'string', 'max:1000']]);
        abort_if($registration->status !== 'pending', 422, 'Pendaftaran ini sudah diproses.');
        $registration->update([
            'status' => 'rejected', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null, 'password' => null,
        ]);
        AuditService::record('employee.registration.reject', $registration);
        return back()->with('success', 'Pendaftaran ditolak.');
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
}
