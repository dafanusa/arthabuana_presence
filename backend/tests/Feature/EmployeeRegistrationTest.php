<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\EmployeeRegistrationRequest;
use App\Models\Notification;
use App\Models\OfficeLocation;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkSchedule;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_employee_can_register_and_admin_can_approve_request(): void
    {
        [$departmentId, $positionId] = $this->referenceData();

        $this->postJson('/api/register', [
            'name' => 'Employee Baru', 'employee_code' => 'EMP-NEW', 'username' => 'employee.new',
            'department_id' => $departmentId, 'position_id' => $positionId,
            'email' => 'employee.new@example.com', 'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123',
            'device_token' => 'test-fcm-token-registration',
        ])->assertCreated();

        $registration = EmployeeRegistrationRequest::firstOrFail();
        $this->assertSame('pending', $registration->status);
        $this->assertDatabaseMissing('users', ['username' => 'employee.new']);

        $admin = User::create([
            'role_id' => Role::where('code', 'admin')->value('id'), 'username' => 'admin.verify',
            'name' => 'Admin Verify', 'email' => 'admin.verify@example.com',
            'password' => 'admin-password-123', 'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/employee-registrations/'.$registration->id.'/approve', [
            'effective_from' => now()->toDateString(),
        ])->assertSessionHas('success');

        $user = User::where('username', 'employee.new')->firstOrFail();
        $this->assertTrue(Hash::check('strong-password-123', $user->password));
        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id, 'employee_code' => 'EMP-NEW',
            'department_id' => $departmentId, 'position_id' => $positionId,
        ]);
        $this->assertDatabaseHas('employee_registration_requests', ['id' => $registration->id, 'status' => 'approved', 'password' => null]);
        $this->assertDatabaseHas('user_device_tokens', ['user_id' => $user->id, 'token' => 'test-fcm-token-registration']);
    }

    public function test_admin_can_approve_selected_registrations_and_delete_processed_history(): void
    {
        [$departmentId, $positionId] = $this->referenceData();
        $registrations = collect(range(1, 2))->map(fn (int $number) => EmployeeRegistrationRequest::create([
            'name' => 'Bulk Employee '.$number, 'employee_code' => 'BULK-'.$number,
            'department_id' => $departmentId, 'position_id' => $positionId,
            'username' => 'bulk.employee'.$number, 'email' => 'bulk'.$number.'@example.com',
            'password' => Hash::make('strong-password-123'), 'status' => 'pending',
        ]));
        $admin = User::create([
            'role_id' => Role::where('code', 'admin')->value('id'), 'username' => 'admin.bulk',
            'name' => 'Admin Bulk', 'email' => 'admin.bulk@example.com',
            'password' => 'admin-password-123', 'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/employee-registrations/bulk-approve', [
            'registration_ids' => $registrations->pluck('id')->all(),
            'effective_from' => now()->toDateString(),
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('employees', 2);
        $this->assertDatabaseHas('employee_registration_requests', ['id' => $registrations[0]->id, 'status' => 'approved']);
        $this->assertDatabaseHas('employee_registration_requests', ['id' => $registrations[1]->id, 'status' => 'approved']);

        $this->actingAs($admin)->post('/employee-registrations/bulk-delete', [
            'registration_ids' => $registrations->pluck('id')->all(),
        ])->assertSessionHas('success');

        $this->assertDatabaseMissing('employee_registration_requests', ['id' => $registrations[0]->id]);
        $this->assertDatabaseMissing('employee_registration_requests', ['id' => $registrations[1]->id]);
    }

    public function test_employee_can_request_attendance_correction_and_admin_can_approve_it(): void
    {
        [$departmentId, $positionId] = $this->referenceData();
        $employeeUser = User::create([
            'role_id' => Role::where('code', 'employee')->value('id'), 'username' => 'correction.employee',
            'name' => 'Correction Employee', 'email' => 'correction.employee@example.com',
            'password' => 'strong-password-123', 'is_active' => true,
        ]);
        $office = OfficeLocation::firstOrFail();
        $schedule = WorkSchedule::where('code', 'ABP-WIT-REGULER')->firstOrFail();
        $employee = Employee::create([
            'user_id' => $employeeUser->id, 'employee_code' => 'CORR-001',
            'department_id' => $departmentId, 'position_id' => $positionId,
            'primary_office_location_id' => $office->id, 'is_active' => true,
        ]);
        EmployeeSchedule::create([
            'employee_id' => $employee->id, 'work_schedule_id' => $schedule->id,
            'office_location_id' => $office->id, 'effective_from' => '2026-12-28',
        ]);
        $this->withToken($employeeUser->createToken('Test Android', ['employee'])->plainTextToken)
            ->postJson('/api/attendance-corrections', [
                'work_date' => '2026-12-28', 'check_in' => '07:10', 'reason' => 'Lupa menekan tombol absen.',
            ])->assertCreated();

        $admin = User::create([
            'role_id' => Role::where('code', 'admin')->value('id'), 'username' => 'admin.correction',
            'name' => 'Admin Correction', 'email' => 'admin.correction@example.com',
            'password' => 'admin-password-123', 'is_active' => true,
        ]);
        $correction = \App\Models\AttendanceCorrectionRequest::firstOrFail();
        $this->actingAs($admin)->post('/attendance-corrections/'.$correction->id.'/review', ['decision' => 'approved'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('attendance_records', ['employee_id' => $employee->id, 'work_date' => '2026-12-28']);
        $this->assertDatabaseHas('attendance_correction_requests', ['id' => $correction->id, 'status' => 'approved']);
        $this->assertDatabaseHas('notifications', ['user_id' => $employeeUser->id, 'type' => 'attendance_correction']);
    }

    private function referenceData(): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'REG', 'name' => 'Registration Department', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $positionId = DB::table('positions')->insertGetId([
            'department_id' => $departmentId, 'code' => 'REG-POS', 'name' => 'Registration Position',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return [$departmentId, $positionId];
    }
}
