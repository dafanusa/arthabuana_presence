<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('work_schedule_office_locations')) {
            Schema::create('work_schedule_office_locations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('work_schedule_id')->constrained()->cascadeOnDelete();
                $table->foreignId('office_location_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['work_schedule_id', 'office_location_id'], 'wsol_schedule_office_unique');
            });
        }

        DB::table('employee_schedules')->select('work_schedule_id', 'office_location_id')->distinct()->get()
            ->each(function ($assignment): void {
                DB::table('work_schedule_office_locations')->insertOrIgnore([
                    'work_schedule_id' => $assignment->work_schedule_id,
                    'office_location_id' => $assignment->office_location_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedule_office_locations');
    }
};
