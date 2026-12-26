<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\WorkSchedule;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_super_admin_can_open_management_and_export_reports(): void
    {
        $this->actingAs($this->user('super_admin'));

        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Kehadiran');
        $this->get('/master/office_locations/create')->assertOk()->assertSee('Lokasi Kantor');
        $this->get('/employees/create')->assertOk()->assertSee('Tambah Karyawan');
        $this->get('/reports')->assertOk()->assertSee('Laporan Kehadiran');
        $this->get('/settings')->assertOk()->assertSee('Maksimal hari per pengajuan izin');
        $this->put('/settings', ['max_leave_days' => 14])->assertRedirect();
        $this->assertDatabaseHas('system_settings', ['key' => 'max_leave_days', 'value' => '14']);

        $excel = $this->get('/reports/excel');
        $excel->assertOk()->assertDownload();
        $this->assertStringStartsWith('PK', $excel->streamedContent());

        $pdf = $this->get('/reports/pdf');
        $pdf->assertOk()->assertDownload();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_admin_cannot_change_sensitive_configuration(): void
    {
        $this->actingAs($this->user('admin'));

        $this->get('/dashboard')->assertOk();
        $this->get('/attendance')->assertOk();
        $this->get('/master/office_locations')->assertForbidden();
        $this->get('/admins')->assertForbidden();
        $this->get('/employees/create')->assertForbidden();
        $this->get('/settings')->assertForbidden();
        $this->put('/settings', ['max_leave_days' => 14])->assertForbidden();
    }

    public function test_super_admin_can_get_coordinates_from_google_maps_link(): void
    {
        $this->actingAs($this->user('super_admin'));
        $mapsUrl = 'https://www.google.com/maps/place/Kantor/@-8.123456,115.123456,17z/data=!3m1!4b1';

        $this->postJson('/master/office-locations/resolve', ['maps_url' => $mapsUrl])
            ->assertOk()
            ->assertJsonPath('latitude', -8.123456)
            ->assertJsonPath('longitude', 115.123456);

        $this->post('/master/office_locations', [
            'code' => 'MAPS-OFFICE', 'name' => 'Maps Office', 'maps_url' => $mapsUrl,
            'radius_m' => 100, 'max_accuracy_m' => 50, 'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('office_locations', [
            'code' => 'MAPS-OFFICE', 'latitude' => -8.123456, 'longitude' => 115.123456,
        ]);
    }

    public function test_editing_schedule_end_updates_checkout_cutoff_by_default(): void
    {
        $this->actingAs($this->user('super_admin'));
        $schedule = WorkSchedule::create([
            'code' => 'EDIT-SHIFT', 'name' => 'Jadwal Edit',
            'starts_at' => '07:00', 'ends_at' => '17:00', 'end_day_offset' => 0,
            'check_in_opens_at' => '07:00', 'check_in_open_day_offset' => 0,
            'check_in_closes_at' => '08:00', 'check_in_close_day_offset' => 0,
            'check_out_opens_at' => '16:00', 'check_out_open_day_offset' => 0,
            'check_out_closes_at' => '17:00', 'check_out_close_day_offset' => 0,
            'late_tolerance_minutes' => 0, 'work_days' => [1, 2, 3, 4, 5, 6], 'is_active' => true,
        ]);

        $this->put('/master/work_schedules/'.$schedule->id, [
            'code' => 'EDIT-SHIFT', 'name' => 'Jadwal Edit',
            'starts_at' => '07:00', 'ends_at' => '23:00', 'end_day_offset' => 0,
            'check_in_opens_at' => '07:00', 'check_in_open_day_offset' => 0,
            'check_in_closes_at' => '08:00', 'check_in_close_day_offset' => 0,
            'check_out_opens_at' => '16:00', 'check_out_open_day_offset' => 0,
            'check_out_closes_at' => '17:00', 'check_out_close_day_offset' => 0,
            'late_tolerance_minutes' => 0, 'work_days' => [1, 2, 3, 4, 5, 6],
            'checkout_follows_end' => 1, 'is_active' => 1,
        ])->assertRedirect('/master/work_schedules');

        $this->assertDatabaseHas('work_schedules', [
            'id' => $schedule->id, 'ends_at' => '23:00:00', 'check_out_closes_at' => '23:00:00',
        ]);
    }

    public function test_super_admin_can_open_work_schedule_edit_form(): void
    {
        $this->actingAs($this->user('super_admin'));
        $schedule = WorkSchedule::create([
            'code' => 'FORM-SHIFT', 'name' => 'Jadwal Form',
            'starts_at' => '07:00', 'ends_at' => '17:00', 'end_day_offset' => 0,
            'check_in_opens_at' => '07:00', 'check_in_open_day_offset' => 0,
            'check_in_closes_at' => '08:00', 'check_in_close_day_offset' => 0,
            'check_out_opens_at' => '16:00', 'check_out_open_day_offset' => 0,
            'check_out_closes_at' => '17:00', 'check_out_close_day_offset' => 0,
            'late_tolerance_minutes' => 0, 'work_days' => [1, 2, 3, 4, 5, 6], 'is_active' => true,
        ]);

        $this->get('/master/work_schedules/'.$schedule->id.'/edit')
            ->assertOk()->assertSee('Batas pulang otomatis mengikuti Jam Selesai');
    }

    private function user(string $role): User
    {
        return User::create([
            'role_id' => Role::where('code', $role)->value('id'),
            'username' => $role.'.test', 'name' => ucfirst($role).' Test',
            'email' => $role.'.test@example.com', 'password' => 'valid-password-123', 'is_active' => true,
        ]);
    }
}
