<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OfficeLocation extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'address', 'latitude', 'longitude', 'radius_m', 'max_accuracy_m', 'is_active'];

    protected function casts(): array
    {
        return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'radius_m' => 'integer',
            'max_accuracy_m' => 'integer', 'is_active' => 'boolean'];
    }
}
