<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_number', 'name', 'nik', 'phone', 'address', 'birth_date', 'gender',
        'position', 'department', 'join_date', 'employment_type',
        'basic_salary', 'position_allowance',
        'bpjs_kes_employee_pct', 'bpjs_kes_employer_pct',
        'bpjs_tk_jht_employee_pct', 'bpjs_tk_jht_employer_pct',
        'bpjs_tk_jp_employee_pct', 'bpjs_tk_jp_employer_pct',
        'bank_name', 'bank_account_number', 'bank_account_name',
        'npwp', 'bpjs_kes_number', 'bpjs_tk_number',
        'is_active', 'user_id',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'join_date' => 'date',
        'is_active' => 'boolean',
        'basic_salary' => 'float',
        'position_allowance' => 'float',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function payrollItems(): HasMany { return $this->hasMany(PayrollItem::class); }
    public function attendanceRecords(): HasMany { return $this->hasMany(AttendanceRecord::class); }

    public function getPositionLabelAttribute(): string
    {
        return match($this->position) {
            'doctor' => 'Dokter',
            'nurse' => 'Perawat',
            'midwife' => 'Bidan',
            'pharmacist' => 'Apoteker/Farmasi',
            'admin' => 'Administrasi',
            'general' => 'Umum',
            default => ucfirst($this->position),
        };
    }
}
