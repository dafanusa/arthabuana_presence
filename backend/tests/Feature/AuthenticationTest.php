<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_admin_can_log_in_to_web_and_employee_cannot(): void
    {
        $admin = User::create([
            'role_id' => Role::where('code', 'admin')->value('id'),
            'username' => 'admin.test',
            'name' => 'Admin Test',
            'email' => 'admin.test@example.com',
            'password' => 'valid-password-123',
            'is_active' => true,
        ]);

        $this->post('/login', ['username' => 'admin.test', 'password' => 'valid-password-123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $employee = $this->createEmployee();
        $this->post('/login', ['username' => $employee->user->username, 'password' => 'valid-password-123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_employee_receives_sanctum_token_and_only_own_profile(): void
    {
        $employee = $this->createEmployee();

        $response = $this->postJson('/api/login', [
            'username' => $employee->user->username,
            'password' => 'valid-password-123',
            'device_name' => 'Test Android',
        ])->assertOk()->assertJsonPath('user.employee_code', $employee->employee_code);

        $token = $response->json('token');
        $this->withToken($token)->getJson('/api/me')
            ->assertOk()->assertJsonPath('username', $employee->user->username);
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_inactive_employee_is_denied_a_token(): void
    {
        $employee = $this->createEmployee();
        $employee->update(['is_active' => false]);

        $this->postJson('/api/login', [
            'username' => $employee->user->username,
            'password' => 'valid-password-123',
            'device_name' => 'Test Android',
        ])->assertUnauthorized();
    }

    public function test_employee_can_update_personal_profile_and_photo(): void
    {
        $employee = $this->createEmployee();
        Storage::fake('public');
        $token = $employee->user->createToken('Test Android', ['employee'])->plainTextToken;

        $this->withToken($token)->post('/api/profile', [
            'name' => 'Employee Updated',
            'email' => 'employee.updated@example.com',
            'phone' => '081234567890',
            'photo' => UploadedFile::fake()->image('profile.jpg'),
        ])->assertOk()
            ->assertJsonPath('name', 'Employee Updated')
            ->assertJsonPath('email', 'employee.updated@example.com')
            ->assertJsonPath('phone', '081234567890');

        $this->assertDatabaseHas('users', [
            'id' => $employee->user_id,
            'name' => 'Employee Updated',
            'email' => 'employee.updated@example.com',
        ]);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'phone' => '081234567890',
        ]);

        $employee->refresh();
        $this->assertNotNull($employee->photo_path);
        Storage::disk('public')->assertExists($employee->photo_path);
    }

    private function createEmployee(): Employee
    {
        $user = User::create([
            'role_id' => Role::where('code', 'employee')->value('id'),
            'username' => 'employee.test',
            'name' => 'Employee Test',
            'email' => 'employee.test@example.com',
            'password' => 'valid-password-123',
            'is_active' => true,
        ]);

        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'TEST', 'name' => 'Test Department', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $positionId = DB::table('positions')->insertGetId([
            'department_id' => $departmentId, 'code' => 'TEST', 'name' => 'Test Position',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return Employee::create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-TEST',
            'department_id' => $departmentId,
            'position_id' => $positionId,
            'is_active' => true,
        ]);
    }
}
