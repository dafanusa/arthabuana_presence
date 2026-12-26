<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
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

    private function user(string $role): User
    {
        return User::create([
            'role_id' => Role::where('code', $role)->value('id'),
            'username' => $role.'.test', 'name' => ucfirst($role).' Test',
            'email' => $role.'.test@example.com', 'password' => 'valid-password-123', 'is_active' => true,
        ]);
    }
}
