<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollPeriod extends Model
{
    protected $fillable = [
        'period_month', 'period_year', 'name', 'payment_date', 'status',
        'total_gross', 'total_deduction', 'total_net', 'created_by', 'finalized_by',
        'finalized_at', 'journal_entry_id'
    ];
    protected $casts = ['payment_date' => 'date', 'finalized_at' => 'datetime'];

    public function items(): HasMany { return $this->hasMany(PayrollItem::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }

    public function getPeriodNameAttribute(): string
    {
        $months = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        return $months[$this->period_month] . ' ' . $this->period_year;
    }
}
