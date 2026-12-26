<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'employee' => 'Karyawan',
        ] as $code => $name) {
            Role::updateOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
