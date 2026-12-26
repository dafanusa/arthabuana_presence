<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkSchedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'starts_at', 'ends_at', 'end_day_offset',
        'check_in_opens_at', 'check_in_open_day_offset', 'check_in_closes_at', 'check_in_close_day_offset',
        'check_out_opens_at', 'check_out_open_day_offset', 'check_out_closes_at', 'check_out_close_day_offset',
        'checkout_follows_end', 'late_tolerance_minutes', 'work_days', 'is_active',
    ];

    protected function casts(): array
    {
        return ['work_days' => 'array', 'is_active' => 'boolean', 'end_day_offset' => 'integer',
            'check_in_open_day_offset' => 'integer', 'check_in_close_day_offset' => 'integer',
            'check_out_open_day_offset' => 'integer', 'check_out_close_day_offset' => 'integer',
            'checkout_follows_end' => 'boolean',
            'late_tolerance_minutes' => 'integer'];
    }

    public function officeLocations(): BelongsToMany
    {
        return $this->belongsToMany(OfficeLocation::class, 'work_schedule_office_locations');
    }
}
