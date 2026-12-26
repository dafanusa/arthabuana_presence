<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function maxLeaveDays(): int
    {
        return (int) static::where('key', 'max_leave_days')->value('value') ?: 31;
    }

    public static function defaultWorkScheduleId(): ?int
    {
        return static::integerValue('default_work_schedule_id');
    }

    public static function defaultOfficeLocationId(): ?int
    {
        return static::integerValue('default_office_location_id');
    }

    private static function integerValue(string $key): ?int
    {
        $value = static::where('key', $key)->value('value');

        return $value !== null && (int) $value > 0 ? (int) $value : null;
    }
}
