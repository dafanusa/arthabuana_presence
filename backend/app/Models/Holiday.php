<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holiday extends Model
{
    protected $fillable = ['holiday_date', 'name', 'office_location_id'];

    protected function casts(): array { return ['holiday_date' => 'date']; }

    public function officeLocation(): BelongsTo { return $this->belongsTo(OfficeLocation::class); }
}
