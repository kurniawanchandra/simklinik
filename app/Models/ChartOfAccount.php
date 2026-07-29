<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChartOfAccount extends Model
{
    protected $fillable = [
        'code', 'name', 'type', 'normal_balance', 'parent_id',
        'is_active', 'description', 'sort_order'
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ChartOfAccount::class, 'parent_id')->orderBy('code');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class, 'chart_of_account_id');
    }

    public function getBalanceAttribute(): float
    {
        $debit = $this->journalLines()->whereHas('journalEntry', fn($q) => $q->where('status', 'posted'))->sum('debit');
        $credit = $this->journalLines()->whereHas('journalEntry', fn($q) => $q->where('status', 'posted'))->sum('credit');
        return $this->normal_balance === 'debit' ? $debit - $credit : $credit - $debit;
    }

    public function scopeActive($query) { return $query->where('is_active', true); }
    public function scopeOfType($query, string $type) { return $query->where('type', $type); }
}
