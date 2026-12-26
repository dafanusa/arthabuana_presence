<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $scheduleId = DB::table('work_schedules')->where('code', 'ABP-WIT-REGULER')->value('id');
        $schedule = [
            'code' => 'ABP-WIT-REGULER',
            'name' => 'Jadwal Default Kantor – WIT (Senin–Sabtu)',
            'starts_at' => '07:00:00', 'ends_at' => '17:00:00', 'end_day_offset' => 0,
            'check_in_opens_at' => '07:00:00', 'check_in_open_day_offset' => 0,
            'check_in_closes_at' => '08:00:00', 'check_in_close_day_offset' => 0,
            'check_out_opens_at' => '16:00:00', 'check_out_open_day_offset' => 0,
            'check_out_closes_at' => '17:00:00', 'check_out_close_day_offset' => 0,
            'late_tolerance_minutes' => 60, 'work_days' => json_encode([1, 2, 3, 4, 5, 6]),
            'is_active' => true, 'updated_at' => $now,
        ];

        if ($scheduleId) {
            DB::table('work_schedules')->where('id', $scheduleId)->update($schedule);
        } else {
            $schedule['created_at'] = $now;
            $scheduleId = DB::table('work_schedules')->insertGetId($schedule);
        }

        DB::table('system_settings')->updateOrInsert(
            ['key' => 'default_work_schedule_id'],
            ['value' => (string) $scheduleId, 'updated_at' => $now, 'created_at' => $now],
        );
    }

    public function down(): void
    {
        DB::table('system_settings')->where('key', 'default_work_schedule_id')->delete();
        DB::table('work_schedules')->where('code', 'ABP-WIT-REGULER')->delete();
    }
};
