<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PettyCashRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'request_date', 'reference_number', 'requested_by', 'purpose', 'category',
        'chart_of_account_id', 'amount', 'status', 'reviewed_by', 'reviewed_at', 'review_notes',
        'disbursed_by', 'disbursed_at', 'expense_id'
    ];
    protected $casts = ['request_date' => 'date', 'reviewed_at' => 'datetime', 'disbursed_at' => 'datetime', 'amount' => 'float'];

    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function disbursedBy(): BelongsTo { return $this->belongsTo(User::class, 'disbursed_by'); }
    public function account(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id'); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
}
