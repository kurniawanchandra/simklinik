<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'transaction_date', 'reference_number', 'expense_category', 'vendor_name',
        'description', 'amount', 'payment_method', 'receipt_number',
        'chart_of_account_id', 'status', 'journal_entry_id', 'created_by'
    ];
    protected $casts = ['transaction_date' => 'date', 'amount' => 'float'];

    public function account(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id'); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function getCategoryLabelAttribute(): string
    {
        return match($this->expense_category) {
            'medicine' => 'Pembelian Obat',
            'bmhp' => 'BMHP',
            'operational' => 'Operasional',
            'maintenance' => 'Pemeliharaan',
            'salary' => 'Gaji & Tunjangan',
            'other' => 'Lain-lain',
            default => $this->expense_category,
        };
    }
}
