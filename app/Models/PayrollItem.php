<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_period_id', 'employee_id',
        'basic_salary', 'position_allowance', 'shift_allowance', 'medical_incentive', 'overtime_pay', 'other_allowance', 'gross_salary',
        'bpjs_kes_deduction', 'bpjs_jht_deduction', 'bpjs_jp_deduction', 'loan_deduction', 'late_deduction', 'other_deduction', 'total_deduction',
        'net_salary', 'working_days', 'present_days', 'night_shifts', 'notes', 'status'
    ];
    protected $casts = [
        'basic_salary' => 'float', 'position_allowance' => 'float', 'shift_allowance' => 'float',
        'medical_incentive' => 'float', 'gross_salary' => 'float', 'net_salary' => 'float',
        'total_deduction' => 'float'
    ];

    public function payrollPeriod(): BelongsTo { return $this->belongsTo(PayrollPeriod::class); }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
}
