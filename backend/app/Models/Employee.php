<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'employee_code', 'department_id', 'position_id',
        'primary_office_location_id', 'phone', 'hired_on', 'photo_path', 'is_active',
    ];

    protected function casts(): array
    {
        return ['hired_on' => 'date', 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function position(): BelongsTo { return $this->belongsTo(Position::class); }
    public function primaryOfficeLocation(): BelongsTo { return $this->belongsTo(OfficeLocation::class, 'primary_office_location_id'); }
    public function schedules(): HasMany { return $this->hasMany(EmployeeSchedule::class); }
    public function attendanceRecords(): HasMany { return $this->hasMany(AttendanceRecord::class); }
    public function leaveRequests(): HasMany { return $this->hasMany(LeaveRequest::class); }
}
