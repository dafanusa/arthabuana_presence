<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_schedules', function (Blueprint $table): void {
            $table->boolean('checkout_follows_end')->default(true)->after('check_out_close_day_offset');
        });

        DB::table('work_schedules')->update(['checkout_follows_end' => true]);
    }

    public function down(): void
    {
        Schema::table('work_schedules', function (Blueprint $table): void {
            $table->dropColumn('checkout_follows_end');
        });
    }
};
