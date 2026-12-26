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
}
