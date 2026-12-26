<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OfficeLocation;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkSchedule;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeHistoryDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_pages_survive_soft_and_hard_employee_deletion(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::create([
            'role_id' => Role::where('code', 'super_admin')->value('id'), 'username' => 'history.admin',
            'name' => 'History Admin', 'email' => 'history-admin@example.com',
            'password' => 'secure-password-123', 'is_active' => true,
        ]);
        $user = User::create([
            'role_id' => Role::where('code', 'employee')->value('id'), 'username' => 'history.employee',
            'name' => 'Karyawan Histori', 'email' => 'history-employee@example.com',
            'password' => 'secure-password-123', 'is_active' => true,
        ]);
        $department = Department::create(['code' => 'HIS', 'name' => 'Histori', 'is_active' => true]);
        $position = Position::create(['code' => 'HIS-STAFF', 'name' => 'Staf Histori', 'department_id' => $department->id, 'is_active' => true]);
        $employee = Employee::create([
            'user_id' => $user->id, 'employee_code' => 'HIS-001', 'department_id' => $department->id,
            'position_id' => $position->id, 'is_active' => true,
        ]);
        $office = OfficeLocation::create([
            'code' => 'HIS-HQ', 'name' => 'Kantor Histori', 'latitude' => 0, 'longitude' => 0,
            'radius_m' => 100, 'max_accuracy_m' => 50, 'is_active' => true,
        ]);
        $schedule = WorkSchedule::create([
            'code' => 'HIS-DAY', 'name' => 'Jadwal Histori', 'starts_at' => '08:00', 'ends_at' => '17:00',
            'end_day_offset' => 0, 'check_in_opens_at' => '07:00', 'check_in_open_day_offset' => 0,
            'check_in_closes_at' => '09:00', 'check_in_close_day_offset' => 0,
            'check_out_opens_at' => '16:00', 'check_out_open_day_offset' => 0,
            'check_out_closes_at' => '18:00', 'check_out_close_day_offset' => 0,
            'late_tolerance_minutes' => 0, 'work_days' => [1, 2, 3, 4, 5, 6], 'is_active' => true,
        ]);
        $assignment = EmployeeSchedule::create([
            'employee_id' => $employee->id, 'work_schedule_id' => $schedule->id, 'office_location_id' => $office->id,
            'effective_from' => '2026-12-01', 'employee_name_snapshot' => $user->name,
            'employee_code_snapshot' => $employee->employee_code, 'department_snapshot' => $department->name,
        ]);
        $leaveType = LeaveType::create(['code' => 'HIS-LEAVE', 'name' => 'Izin Histori', 'requires_attachment' => false, 'is_active' => true]);
        $leave = LeaveRequest::create([
            'employee_id' => $employee->id, 'leave_type_id' => $leaveType->id, 'starts_on' => '2026-12-20',
            'ends_on' => '2026-12-20', 'reason' => 'Pengujian histori penghapusan karyawan.', 'status' => 'approved',
            'employee_name_snapshot' => $user->name, 'employee_code_snapshot' => $employee->employee_code,
            'department_snapshot' => $department->name,
        ]);
        $attendance = AttendanceRecord::create([
            'employee_id' => $employee->id, 'employee_schedule_id' => $assignment->id, 'work_schedule_id' => $schedule->id,
            'office_location_id' => $office->id, 'work_date' => '2026-12-20', 'check_in_at' => '2026-12-20 08:00:00',
            'check_in_latitude' => 0, 'check_in_longitude' => 0, 'check_in_accuracy_m' => 5, 'check_in_distance_m' => 0,
            'is_late' => false, 'late_minutes' => 0, 'employee_name_snapshot' => $user->name,
            'employee_code_snapshot' => $employee->employee_code, 'department_snapshot' => $department->name,
        ]);
        $correction = AttendanceCorrectionRequest::create([
            'employee_id' => $employee->id, 'attendance_record_id' => $attendance->id, 'work_date' => '2026-12-20',
            'requested_check_in_at' => '2026-12-20 08:00:00', 'reason' => 'Pengujian koreksi histori.', 'status' => 'pending',
            'employee_name_snapshot' => $user->name, 'employee_code_snapshot' => $employee->employee_code,
            'department_snapshot' => $department->name,
        ]);

        $this->actingAs($admin);
        $employee->delete();
        $this->get('/leaves')->assertOk()->assertSee('Karyawan Histori');
        $this->get('/attendance-corrections')->assertOk()->assertSee('Karyawan Histori');
        $this->get('/dashboard')->assertOk();
        $this->get('/reports')->assertOk();

        Employee::withTrashed()->findOrFail($employee->id)->forceDelete();

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'employee_id' => null]);
        $this->assertDatabaseHas('attendance_records', ['id' => $attendance->id, 'employee_id' => null]);
        $this->assertDatabaseHas('attendance_correction_requests', ['id' => $correction->id, 'employee_id' => null]);
        $this->get('/leaves')->assertOk()->assertSee('Karyawan Histori');
        $this->get('/attendance-corrections')->assertOk()->assertSee('Karyawan Histori');
        $this->get('/dashboard')->assertOk();
        $this->get('/reports')->assertOk()->assertSee('Karyawan Histori');
    }
}
