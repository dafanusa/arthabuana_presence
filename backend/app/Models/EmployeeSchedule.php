<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSchedule extends Model
{
    protected $fillable = [
        'employee_id', 'work_schedule_id', 'office_location_id', 'effective_from', 'effective_until',
        'employee_name_snapshot', 'employee_code_snapshot', 'department_snapshot',
    ];

    protected function casts(): array { return ['effective_from' => 'date', 'effective_until' => 'date']; }

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class)->withTrashed(); }
    public function workSchedule(): BelongsTo { return $this->belongsTo(WorkSchedule::class); }
    public function officeLocation(): BelongsTo { return $this->belongsTo(OfficeLocation::class); }
}
