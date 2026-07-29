<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkShift extends Model
{
    protected $fillable = ['name', 'start_time', 'end_time', 'is_night_shift', 'night_shift_allowance', 'is_active'];
    protected $casts = ['is_night_shift' => 'boolean', 'is_active' => 'boolean', 'night_shift_allowance' => 'float'];

    public function attendanceRecords(): HasMany { return $this->hasMany(AttendanceRecord::class); }
}
