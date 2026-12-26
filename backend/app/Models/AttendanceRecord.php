<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'employee_id', 'employee_schedule_id', 'work_schedule_id', 'office_location_id', 'work_date',
        'check_in_at', 'check_in_latitude', 'check_in_longitude', 'check_in_accuracy_m', 'check_in_distance_m',
        'check_out_at', 'check_out_latitude', 'check_out_longitude', 'check_out_accuracy_m', 'check_out_distance_m',
        'is_late', 'late_minutes', 'employee_name_snapshot', 'employee_code_snapshot', 'department_snapshot',
    ];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'check_in_at' => 'datetime', 'check_out_at' => 'datetime',
            'is_late' => 'boolean', 'late_minutes' => 'integer'];
    }

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class)->withTrashed(); }
    public function employeeSchedule(): BelongsTo { return $this->belongsTo(EmployeeSchedule::class); }
    public function workSchedule(): BelongsTo { return $this->belongsTo(WorkSchedule::class); }
    public function officeLocation(): BelongsTo { return $this->belongsTo(OfficeLocation::class); }
}
