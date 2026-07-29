<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Revenue extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'transaction_date', 'reference_number', 'unit', 'poly_name',
        'service_unit_id', 'polyclinic_id', 'payment_method',
        'patient_name', 'patient_number', 'service_description', 'total_amount',
        'jasmed_doctor', 'jasmed_nurse', 'operational_revenue',
        'insurance_claim_number', 'insurance_claim_date',
        'status', 'journal_entry_id', 'created_by'
    ];
    protected $casts = [
        'transaction_date' => 'date',
        'insurance_claim_date' => 'date',
        'total_amount' => 'float',
        'jasmed_doctor' => 'float',
        'jasmed_nurse' => 'float',
        'operational_revenue' => 'float',
    ];

    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function serviceUnit(): BelongsTo { return $this->belongsTo(ServiceUnit::class); }
    public function polyclinic(): BelongsTo { return $this->belongsTo(Polyclinic::class); }

    public function getUnitLabelAttribute(): string
    {
        return match($this->unit) {
            'outpatient' => 'Rawat Jalan',
            'inpatient' => 'Rawat Inap',
            'pharmacy' => 'Farmasi',
            default => $this->unit,
        };
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match($this->payment_method) {
            'cash' => 'Tunai',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'bpjs' => 'Klaim BPJS',
            'insurance' => 'Asuransi Swasta',
            default => $this->payment_method,
        };
    }
}
