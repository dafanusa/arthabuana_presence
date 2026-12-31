<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\OfficeLocation;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_approved_leave_changes_history_and_month_summary(): void
    {
        [$employee, $admin, $type] = $this->prepareData();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 10:00:00', 'Asia/Jayapura'));
        $token = $employee->user->createToken('Test Android', ['employee'])->plainTextToken;

        $this->withToken($token)->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('month.absent', 1);
        $this->withToken($token)->getJson('/api/history?month=2026-12')->assertOk()
            ->assertJsonPath('days.0.status', 'absent');

        $this->withToken($token)->postJson('/api/leaves', [
            'leave_type_id' => $type->id,
            'starts_on' => '2026-12-24', 'ends_on' => '2026-12-24',
            'reason' => 'Keperluan keluarga mendesak.',
        ])->assertCreated()->assertJsonPath('request.status', 'pending');

        $this->withToken($token)->getJson('/api/dashboard')->assertJsonPath('month.absent', 1)
            ->assertJsonPath('month.leave', 0);

        Auth::forgetGuards();
        $this->withHeader('Authorization', '')->actingAs($admin)->post('/leaves/1/review', [
            'decision' => 'approved',
        ])->assertRedirect();

        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/dashboard')->assertJsonPath('month.absent', 0)
            ->assertJsonPath('month.leave', 1);
        $this->withToken($token)->getJson('/api/history?month=2026-12')->assertJsonPath('days.0.status', 'leave');
        $this->assertDatabaseHas('notifications', ['user_id' => $employee->user_id, 'type' => 'leave_review']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.approved']);
    }

    public function test_holidays_are_not_counted_as_absence(): void
    {
        [$employee] = $this->prepareData();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 10:00:00', 'Asia/Jayapura'));
        $this->withToken($employee->user->createToken('Test Android')->plainTextToken)
            ->getJson('/api/dashboard')->assertJsonPath('month.absent', 1);

        Holiday::create(['holiday_date' => '2026-12-24', 'name' => 'Libur Perusahaan']);
        $this->getJson('/api/dashboard')->assertJsonPath('month.absent', 0);
        $this->getJson('/api/history?month=2026-12')->assertJsonCount(0, 'days');
    }

    public function test_admin_can_edit_and_cancel_approved_single_day_leave(): void
    {
        [$employee, $admin, $type] = $this->prepareData();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 10:00:00', 'Asia/Jayapura'));
        $token = $employee->user->createToken('Test Android', ['employee'])->plainTextToken;

        $leaveId = $this->withToken($token)->postJson('/api/leaves', [
            'leave_type_id' => $type->id,
            'starts_on' => '2026-12-24', 'ends_on' => '2026-12-24',
            'reason' => 'Keperluan keluarga mendesak.',
        ])->assertCreated()->json('request.id');

        Auth::forgetGuards();
        $this->withHeader('Authorization', '')->actingAs($admin)
            ->post("/leaves/{$leaveId}/review", ['decision' => 'approved'])->assertRedirect();
        $this->get("/leaves/{$leaveId}/edit")->assertOk()
            ->assertSee('Edit Pengajuan Izin')->assertSee('1 hari');
        $this->get('/leaves')->assertOk()->assertSee("/leaves/{$leaveId}/edit")
            ->assertDontSee("editLeave{$leaveId}");
        $this->put("/leaves/{$leaveId}", [
            'leave_type_id' => $type->id,
            'starts_on' => '2026-12-24', 'ends_on' => '2026-12-24',
            'reason' => 'Keperluan keluarga yang diperbarui.',
        ])->assertRedirect('/leaves');
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveId, 'status' => 'approved',
            'reason' => 'Keperluan keluarga yang diperbarui.',
        ]);

        $this->post("/leaves/{$leaveId}/cancel", [
            'cancellation_reason' => 'Persetujuan sebelumnya keliru.',
        ])->assertRedirect();
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveId, 'status' => 'cancelled',
            'cancellation_reason' => 'Persetujuan sebelumnya keliru.',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.updated', 'subject_id' => $leaveId]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.cancelled', 'subject_id' => $leaveId]);
        $this->get('/leaves?status=cancelled')->assertOk()->assertSee('Persetujuan sebelumnya keliru.');

        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/dashboard')->assertJsonPath('month.leave', 0)
            ->assertJsonPath('month.absent', 1);
        $this->getJson('/api/leaves')->assertJsonPath('requests.data.0.status', 'cancelled')
            ->assertJsonPath('requests.data.0.cancellation_reason', 'Persetujuan sebelumnya keliru.');
        $this->postJson('/api/leaves', [
            'leave_type_id' => $type->id,
            'starts_on' => '2026-12-24', 'ends_on' => '2026-12-24',
            'reason' => 'Pengajuan ulang setelah pembatalan.',
        ])->assertCreated();

        $otherId = $this->postJson('/api/leaves', [
            'leave_type_id' => $type->id,
            'starts_on' => '2026-12-25', 'ends_on' => '2026-12-25',
            'reason' => 'Pengajuan untuk hari berikutnya.',
        ])->assertCreated()->json('request.id');
        Auth::forgetGuards();
        $this->withHeader('Authorization', '')->actingAs($admin)->from('/leaves')
            ->put("/leaves/{$otherId}", [
                'leave_type_id' => $type->id,
                'starts_on' => '2026-12-24', 'ends_on' => '2026-12-24',
                'reason' => 'Tanggal yang bertabrakan.',
            ])->assertRedirect('/leaves')->assertSessionHasErrors('starts_on');
    }

    private function prepareData(): array
    {
        $this->seed(RoleSeeder::class);
        $admin = User::create(['role_id' => Role::where('code', 'admin')->value('id'),
            'username' => 'admin.test', 'name' => 'Admin Test',
            'email' => 'admin@example.com', 'password' => 'secure-password-123', 'is_active' => true]);
        $user = User::create(['role_id' => Role::where('code', 'employee')->value('id'),
            'username' => 'employee.test', 'name' => 'Employee Test',
            'email' => 'employee@example.com', 'password' => 'secure-password-123', 'is_active' => true]);
        $department = Department::create(['code' => 'OPS', 'name' => 'Operasional', 'is_active' => true]);
        $position = Position::create(['code' => 'STAFF', 'name' => 'Staf',
            'department_id' => $department->id, 'is_active' => true]);
        $employee = Employee::create(['user_id' => $user->id, 'employee_code' => 'EMP-001',
            'department_id' => $department->id, 'position_id' => $position->id, 'is_active' => true]);
        $office = OfficeLocation::create(['code' => 'HQ', 'name' => 'Kantor Pusat',
            'latitude' => 0, 'longitude' => 0, 'radius_m' => 100,
            'max_accuracy_m' => 50, 'is_active' => true]);
        $schedule = WorkSchedule::create(['code' => 'DAY', 'name' => 'Harian',
            'starts_at' => '08:00', 'ends_at' => '17:00', 'end_day_offset' => 0,
            'check_in_opens_at' => '07:00', 'check_in_open_day_offset' => 0,
            'check_in_closes_at' => '09:00', 'check_in_close_day_offset' => 0,
            'check_out_opens_at' => '16:00', 'check_out_open_day_offset' => 0,
            'check_out_closes_at' => '18:00', 'check_out_close_day_offset' => 0,
            'late_tolerance_minutes' => 0, 'work_days' => [4], 'is_active' => true]);
        EmployeeSchedule::create(['employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id, 'office_location_id' => $office->id,
            'effective_from' => '2026-12-24']);
        $type = LeaveType::create(['code' => 'PERSONAL', 'name' => 'Izin Pribadi',
            'requires_attachment' => false, 'is_active' => true]);

        return [$employee, $admin, $type];
    }
}
