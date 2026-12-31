<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\OfficeLocation;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_gps_radius_and_one_check_in_per_shift(): void
    {
        $this->prepareShift(false);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 08:05:00', 'Asia/Jayapura'));

        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('today.can_check_in', true)
            ->assertJsonPath('office_location.name', 'Head Office');
        $this->postJson('/api/attendance/check-in', $this->position(0, 0, true))->assertUnprocessable();
        $this->postJson('/api/attendance/check-in', $this->position(0, 0.01))->assertUnprocessable();
        $this->postJson('/api/attendance/check-in', $this->position(0, 0))->assertCreated()
            ->assertJsonPath('attendance.is_late', true);
        $this->postJson('/api/attendance/check-in', $this->position(0, 0))->assertUnprocessable();
        $this->assertDatabaseCount('attendance_records', 1);

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 17:00:00', 'Asia/Jayapura'));
        $this->postJson('/api/attendance/check-out', $this->position(0, 0))->assertOk();
        $this->postJson('/api/attendance/check-out', $this->position(0, 0))->assertUnprocessable();
    }

    public function test_employee_only_receives_location_eligibility_without_radius(): void
    {
        $assignment = $this->prepareShift(false);
        $secondOffice = OfficeLocation::create([
            'code' => 'BRANCH-2', 'name' => 'Branch Two', 'latitude' => 0.01,
            'longitude' => 0.01, 'radius_m' => 100, 'max_accuracy_m' => 50, 'is_active' => true,
        ]);
        $assignment->workSchedule->officeLocations()->attach([
            $assignment->office_location_id, $secondOffice->id,
        ]);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 08:05:00', 'Asia/Jayapura'));

        $dashboard = $this->getJson('/api/dashboard')->assertOk();
        $this->assertStringNotContainsString('radius_m', json_encode($dashboard->json()));
        $this->assertStringNotContainsString('max_accuracy_m', json_encode($dashboard->json()));
        $this->postJson('/api/attendance/location-eligibility', $this->position(0, 0))
            ->assertOk()->assertJsonPath('within_area', true)
            ->assertJsonPath('message', 'Di dalam area absensi.');
        $this->postJson('/api/attendance/location-eligibility', $this->position(0.01, 0.01))
            ->assertOk()->assertJsonPath('within_area', true);
        $this->postJson('/api/attendance/location-eligibility', $this->position(0, 0.02))
            ->assertOk()->assertJsonPath('within_area', false)
            ->assertJsonPath('message', 'Di luar area absensi.');
        $this->postJson('/api/attendance/location-eligibility', $this->position(0, 0, true))
            ->assertOk()->assertJsonPath('within_area', false);
        $lowAccuracy = $this->position(0, 0);
        $lowAccuracy['accuracy_m'] = 500;
        $this->postJson('/api/attendance/location-eligibility', $lowAccuracy)
            ->assertOk()->assertJsonPath('within_area', false);

        $this->postJson('/api/attendance/check-in', $this->position(0, 0.02))->assertUnprocessable();
        $checkIn = $this->postJson('/api/attendance/check-in', $this->position(0, 0))->assertCreated();
        $this->assertArrayNotHasKey('check_in_distance_m', $checkIn->json('attendance'));
    }

    public function test_night_shift_checkout_uses_previous_work_date(): void
    {
        $this->prepareShift(true);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 22:00:00', 'Asia/Jayapura'));
        $this->postJson('/api/attendance/check-in', $this->position(0, 0))->assertCreated()
            ->assertJsonPath('attendance.work_date', '2026-12-24');

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-25 06:00:00', 'Asia/Jayapura'));
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('today.can_check_out', true);
        $this->postJson('/api/attendance/check-out', $this->position(0, 0))->assertOk()
            ->assertJsonPath('attendance.work_date', '2026-12-24');
    }

    public function test_dashboard_exposes_assigned_office_on_a_day_without_a_shift(): void
    {
        $this->prepareShift(false);
        $branch = OfficeLocation::create([
            'code' => 'BRANCH', 'name' => 'Branch Office', 'latitude' => -7.981234,
            'longitude' => 112.621234, 'radius_m' => 150,
            'max_accuracy_m' => 50, 'is_active' => true,
        ]);
        EmployeeSchedule::query()->update(['office_location_id' => $branch->id]);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-25 12:00:00', 'Asia/Jayapura'));

        $dashboard = $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('today.office', null)
            ->assertJsonPath('office_location.name', 'Branch Office')
            ->assertJsonPath('office_location.latitude', -7.981234)
            ->assertJsonPath('office_location.longitude', 112.621234);
        $this->assertStringNotContainsString('radius_m', json_encode($dashboard->json()));
    }

    public function test_one_schedule_accepts_check_in_and_check_out_from_multiple_offices(): void
    {
        $assignment = $this->prepareShift(false);
        $secondOffice = OfficeLocation::create([
            'code' => 'BRANCH-2', 'name' => 'Branch Two', 'latitude' => 0.01,
            'longitude' => 0.01, 'radius_m' => 100, 'max_accuracy_m' => 50, 'is_active' => true,
        ]);
        $assignment->workSchedule->officeLocations()->attach([
            $assignment->office_location_id,
            $secondOffice->id,
        ]);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 08:05:00', 'Asia/Jayapura'));

        $this->postJson('/api/attendance/check-in', $this->position(0.01, 0.01))->assertCreated();
        $this->assertDatabaseHas('attendance_records', ['office_location_id' => $secondOffice->id]);

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-24 17:00:00', 'Asia/Jayapura'));
        $this->postJson('/api/attendance/check-out', $this->position(0, 0))->assertOk();
    }

    private function prepareShift(bool $night): EmployeeSchedule
    {
        $this->seed(RoleSeeder::class);
        $user = User::create([
            'role_id' => Role::where('code', 'employee')->value('id'),
            'username' => 'shift.employee', 'name' => 'Shift Employee',
            'email' => 'shift.employee@example.com', 'password' => 'valid-password-123', 'is_active' => true,
        ]);
        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'OPS', 'name' => 'Operations', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $positionId = DB::table('positions')->insertGetId([
            'department_id' => $departmentId, 'code' => 'STAFF', 'name' => 'Staff',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $employee = Employee::create([
            'user_id' => $user->id, 'employee_code' => 'EMP-001',
            'department_id' => $departmentId, 'position_id' => $positionId, 'is_active' => true,
        ]);
        $office = OfficeLocation::create([
            'code' => 'HQ', 'name' => 'Head Office', 'latitude' => 0, 'longitude' => 0,
            'radius_m' => 100, 'max_accuracy_m' => 50, 'is_active' => true,
        ]);
        $employee->update(['primary_office_location_id' => $office->id]);
        $schedule = WorkSchedule::create([
            'code' => $night ? 'NIGHT' : 'DAY', 'name' => 'Test Shift',
            'starts_at' => $night ? '22:00' : '08:00', 'ends_at' => $night ? '06:00' : '17:00',
            'end_day_offset' => $night ? 1 : 0,
            'check_in_opens_at' => $night ? '21:00' : '07:00', 'check_in_open_day_offset' => 0,
            'check_in_closes_at' => $night ? '23:00' : '09:00', 'check_in_close_day_offset' => 0,
            'check_out_opens_at' => $night ? '05:00' : '16:00', 'check_out_open_day_offset' => $night ? 1 : 0,
            'check_out_closes_at' => $night ? '07:00' : '18:00', 'check_out_close_day_offset' => $night ? 1 : 0,
            'late_tolerance_minutes' => 0, 'work_days' => [4], 'is_active' => true,
        ]);
        $assignment = EmployeeSchedule::create([
            'employee_id' => $employee->id, 'work_schedule_id' => $schedule->id,
            'office_location_id' => $office->id, 'effective_from' => '2026-12-24',
        ]);

        $this->withToken($user->createToken('Test Android', ['employee'])->plainTextToken);
        return $assignment->load('workSchedule');
    }

    private function position(float $lat, float $lon, bool $mocked = false): array
    {
        return ['latitude' => $lat, 'longitude' => $lon, 'accuracy_m' => 5, 'is_mocked' => $mocked];
    }
}
