<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $officeId = DB::table('office_locations')->where('code', 'ABP-PUSAT')->value('id');

        if (! $officeId) {
            $officeId = DB::table('office_locations')->insertGetId([
                'code' => 'ABP-PUSAT',
                'name' => 'PT Artha Buana Primacoal',
                'address' => 'PT Artha Buana Primacoal',
                'latitude' => -4.5686032,
                'longitude' => 136.8855133,
                'radius_m' => 100,
                'max_accuracy_m' => 50,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('system_settings')->updateOrInsert(
            ['key' => 'default_office_location_id'],
            ['value' => (string) $officeId, 'updated_at' => $now, 'created_at' => $now],
        );
    }

    public function down(): void
    {
        DB::table('system_settings')->where('key', 'default_office_location_id')->delete();
    }
};
