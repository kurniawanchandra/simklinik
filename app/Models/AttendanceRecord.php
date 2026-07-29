<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'employee_id', 'work_shift_id', 'date', 'check_in', 'check_out',
        'late_minutes', 'late_deduction', 'attendance_status', 'notes'
    ];
    protected $casts = ['date' => 'date', 'check_in' => 'datetime', 'check_out' => 'datetime', 'late_deduction' => 'float'];

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function workShift(): BelongsTo { return $this->belongsTo(WorkShift::class); }
}
