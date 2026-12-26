<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrectionRequest extends Model
{
    protected $fillable = [
        'employee_id', 'attendance_record_id', 'work_date', 'requested_check_in_at',
        'requested_check_out_at', 'reason', 'status', 'reviewed_by', 'reviewed_at',
        'rejection_reason', 'employee_name_snapshot', 'employee_code_snapshot', 'department_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date', 'requested_check_in_at' => 'datetime',
            'requested_check_out_at' => 'datetime', 'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class)->withTrashed(); }
    public function attendanceRecord(): BelongsTo { return $this->belongsTo(AttendanceRecord::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by')->withTrashed(); }
}
