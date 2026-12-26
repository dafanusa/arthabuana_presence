<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveType extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'requires_attachment', 'is_active'];

    protected function casts(): array { return ['requires_attachment' => 'boolean', 'is_active' => 'boolean']; }
}
