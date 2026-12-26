<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeRegistrationRequest extends Model
{
    protected $fillable = [
        'name', 'employee_code', 'department_id', 'position_id', 'username', 'email', 'password', 'fcm_token', 'phone', 'hired_on',
        'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['hired_on' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by')->withTrashed(); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function position(): BelongsTo { return $this->belongsTo(Position::class); }
}
