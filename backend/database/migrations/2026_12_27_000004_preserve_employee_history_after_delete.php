<?php

use App\Models\Employee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['leave_requests', 'attendance_correction_requests', 'attendance_records', 'employee_schedules'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                if (! Schema::hasColumn($table->getTable(), 'employee_name_snapshot')) {
                    $table->string('employee_name_snapshot', 160)->nullable();
                }
                if (! Schema::hasColumn($table->getTable(), 'employee_code_snapshot')) {
                    $table->string('employee_code_snapshot', 32)->nullable();
                }
                if (! Schema::hasColumn($table->getTable(), 'department_snapshot')) {
                    $table->string('department_snapshot', 120)->nullable();
                }
            });
        }

        $this->makeNullableForeignKey('leave_requests', 'employee_id');
        $this->makeNullableForeignKey('attendance_correction_requests', 'employee_id');
        $this->makeNullableForeignKey('attendance_records', 'employee_id');
        $this->makeNullableForeignKey('employee_schedules', 'employee_id');
        $this->makeNullableForeignKey('attendance_records', 'employee_schedule_id', 'employee_schedules');

        foreach (['leave_requests', 'attendance_correction_requests', 'attendance_records', 'employee_schedules'] as $tableName) {
            DB::table($tableName)->orderBy('id')->chunkById(200, function ($rows) use ($tableName): void {
                foreach ($rows as $row) {
                    $employee = $row->employee_id
                        ? Employee::withTrashed()->with(['user', 'department'])->find($row->employee_id)
                        : null;
                    $values = [
                        'employee_name_snapshot' => $employee?->user?->name ?: 'Karyawan sudah dihapus',
                        'employee_code_snapshot' => $employee?->employee_code ?: '-',
                        'department_snapshot' => $employee?->department?->name ?: 'Data tidak tersedia',
                    ];
                    DB::table($tableName)->where('id', $row->id)->update($values);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['leave_requests', 'attendance_correction_requests', 'attendance_records', 'employee_schedules'] as $tableName) {
            $this->restoreRestrictForeignKey($tableName, 'employee_id');
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                foreach (['employee_name_snapshot', 'employee_code_snapshot', 'department_snapshot'] as $column) {
                    if (Schema::hasColumn($tableName, $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
        $this->restoreRestrictForeignKey('attendance_records', 'employee_schedule_id', 'employee_schedules');
    }

    private function makeNullableForeignKey(string $tableName, string $column, string $referencedTable = 'employees'): void
    {
        Schema::table($tableName, function (Blueprint $table) use ($column): void {
            $table->dropForeign([$column]);
        });
        Schema::table($tableName, function (Blueprint $table) use ($column): void {
            $table->unsignedBigInteger($column)->nullable()->change();
        });
        Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable): void {
            $table->foreign($column)->references('id')->on($referencedTable)->nullOnDelete();
        });
    }

    private function restoreRestrictForeignKey(string $tableName, string $column, string $referencedTable = 'employees'): void
    {
        Schema::table($tableName, function (Blueprint $table) use ($column): void {
            $table->dropForeign([$column]);
        });
        Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable): void {
            $table->foreign($column)->references('id')->on($referencedTable)->restrictOnDelete();
        });
    }
};
