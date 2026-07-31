<?php
namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Revenue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AccountingService
{
    public function __construct(private ReferenceNumberService $refService) {}

    /**
     * Create a journal entry with lines. Does NOT post automatically.
     */
    public function createJournalEntry(
        array $lines,
        string $description,
        string $sourceType,
        ?Model $sourceModel = null,
        Carbon|string|null $date = null
    ): JournalEntry {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        return DB::transaction(function () use ($lines, $description, $sourceType, $sourceModel, $date) {
            $totalDebit = collect($lines)->sum('debit');
            $totalCredit = collect($lines)->sum('credit');

            if (abs($totalDebit - $totalCredit) > 0.01) {
                throw new \InvalidArgumentException("Journal tidak balance! Debit: {$totalDebit}, Credit: {$totalCredit}");
            }

            $refNumber = $this->refService->generate('JNL', 'journal_entries', 'reference_number');

            $entry = JournalEntry::create([
                'entry_date' => $date ?? now(),
                'reference_number' => $refNumber,
                'description' => $description,
                'source_type' => $sourceType,
                'source_id' => $sourceModel?->getKey(),
                'status' => 'draft',
            ]);

            foreach ($lines as $line) {
                JournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'chart_of_account_id' => $line['account_id'],
                    'description' => $line['description'] ?? $description,
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                ]);
            }

            return $entry->fresh('lines');
        });
    }

    public function updateJournalEntry(
        JournalEntry $entry,
        array $lines,
        string $description,
        Carbon|string|null $date = null
    ): JournalEntry {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        return DB::transaction(function () use ($entry, $lines, $description, $date) {
            $totalDebit = collect($lines)->sum('debit');
            $totalCredit = collect($lines)->sum('credit');

            if (abs($totalDebit - $totalCredit) > 0.01) {
                throw new \InvalidArgumentException("Jurnal tidak seimbang! Debit: {$totalDebit}, Credit: {$totalCredit}");
            }

            $entry->update([
                'entry_date' => $date ?? $entry->entry_date,
                'description' => $description,
            ]);

            // Delete old lines and re-create updated lines
            $entry->lines()->delete();

            foreach ($lines as $line) {
                JournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'chart_of_account_id' => $line['account_id'],
                    'description' => $line['description'] ?? $description,
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                ]);
            }

            return $entry->fresh('lines');
        });
    }

    public function deleteJournalEntry(JournalEntry $entry): void
    {
        DB::transaction(function () use ($entry) {
            $entry->lines()->delete();
            $entry->delete();
        });
    }

    public function postEntry(JournalEntry $entry): void
    {
        if ($entry->status !== 'draft') {
            throw new \LogicException("Hanya entri berstatus draft yang dapat di-post.");
        }
        $entry->update([
            'status' => 'posted',
            'posted_by' => Auth::id(),
            'posted_at' => now(),
        ]);
    }

    public function voidEntry(JournalEntry $entry, string $reason): JournalEntry
    {
        if ($entry->status === 'void') {
            throw new \LogicException("Entri sudah void.");
        }

        return DB::transaction(function () use ($entry, $reason) {
            // Mark original as void
            $entry->update([
                'status' => 'void',
                'void_reason' => $reason,
                'void_by' => Auth::id(),
                'void_at' => now(),
            ]);

            // Create reversing entry
            $reversingLines = $entry->lines->map(fn($l) => [
                'account_id' => $l->chart_of_account_id,
                'description' => 'VOID: ' . $l->description,
                'debit' => $l->credit,
                'credit' => $l->debit,
            ])->toArray();

            $reversing = $this->createJournalEntry(
                $reversingLines,
                'VOID: ' . $entry->description,
                'Void',
                null,
                now()
            );
            $this->postEntry($reversing);
            return $reversing;
        });
    }

    public function getAccountBalance(int $accountId, ?Carbon $asOf = null): float
    {
        $account = ChartOfAccount::findOrFail($accountId);
        $query = JournalLine::where('chart_of_account_id', $accountId)
            ->whereHas('journalEntry', fn($q) => $q->where('status', 'posted'));
        if ($asOf) {
            $query->whereHas('journalEntry', fn($q) => $q->where('entry_date', '<=', $asOf));
        }
        $debit = $query->sum('debit');
        $credit = $query->sum('credit');
        return $account->normal_balance === 'debit' ? $debit - $credit : $credit - $debit;
    }

    public function getTrialBalance(int $year, int $month): array
    {
        $endDate = Carbon::create($year, $month)->endOfMonth();
        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();

        $results = [];
        foreach ($accounts as $account) {
            $lines = JournalLine::where('chart_of_account_id', $account->id)
                ->whereHas('journalEntry', fn($q) => $q->where('status', 'posted')->where('entry_date', '<=', $endDate))
                ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
                ->first();

            $debit = $lines->total_debit ?? 0;
            $credit = $lines->total_credit ?? 0;

            if ($debit != 0 || $credit != 0) {
                $balance = $account->normal_balance === 'debit' ? $debit - $credit : $credit - $debit;
                $results[] = [
                    'account' => $account,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $balance,
                ];
            }
        }
        return $results;
    }

    public function getBalanceSheet(int $year, ?int $month = null): array
    {
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if ($month) {
            $currentDate = Carbon::create($year, $month, 1);
            $endDate = $currentDate->copy()->endOfMonth();
            $prevDate = $currentDate->copy()->subMonth();
            $prevEndDate = $prevDate->copy()->endOfMonth();

            $currentLabel = $months[$month] . ' ' . $year;
            $prevLabel = $months[(int)$prevDate->month] . ' ' . $prevDate->year;
        } else {
            $endDate = Carbon::create($year, 12, 31)->endOfDay();
            $prevEndDate = Carbon::create($year - 1, 12, 31)->endOfDay();

            $currentLabel = "Tahun {$year}";
            $prevLabel = "Tahun " . ($year - 1);
        }

        $getAccountTotalsAsOf = function (Carbon $asOfDate) {
            return JournalLine::whereHas('journalEntry', fn($q) => $q->where('status', 'posted')->where('entry_date', '<=', $asOfDate))
                ->selectRaw('chart_of_account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
                ->groupBy('chart_of_account_id')
                ->get()
                ->keyBy('chart_of_account_id');
        };

        $currTotals = $getAccountTotalsAsOf($endDate);
        $prevTotals = $getAccountTotalsAsOf($prevEndDate);

        $getGroupBalance = function (string $type, $totalsMap): float {
            $accounts = ChartOfAccount::where('type', $type)->where('is_active', true)->get();
            $sum = 0;
            foreach ($accounts as $acc) {
                $line = $totalsMap->get($acc->id);
                $d = (float)($line->total_debit ?? 0);
                $c = (float)($line->total_credit ?? 0);
                if ($type === 'asset' || $type === 'expense') {
                    $sum += ($d - $c);
                } else {
                    $sum += ($c - $d);
                }
            }
            return $sum;
        };

        $accountsByType = function (string $type) use ($currTotals, $prevTotals): array {
            $accounts = ChartOfAccount::where('type', $type)->where('is_active', true)->orderBy('code')->get();
            return $accounts->map(function ($acc) use ($currTotals, $prevTotals, $type) {
                $currLine = $currTotals->get($acc->id);
                $d = (float)($currLine->total_debit ?? 0);
                $c = (float)($currLine->total_credit ?? 0);
                $balance = ($type === 'asset' || $type === 'expense') ? ($d - $c) : ($c - $d);

                $prevLine = $prevTotals->get($acc->id);
                $pd = (float)($prevLine->total_debit ?? 0);
                $pc = (float)($prevLine->total_credit ?? 0);
                $prevBalance = ($type === 'asset' || $type === 'expense') ? ($pd - $pc) : ($pc - $pd);

                return [
                    'code' => $acc->code,
                    'name' => $acc->name,
                    'balance' => (float)$balance,
                    'prev_balance' => (float)$prevBalance,
                ];
            })->filter(fn($a) => $a['balance'] != 0 || $a['prev_balance'] != 0)->values()->toArray();
        };

        $assets = $accountsByType('asset');
        $liabilities = $accountsByType('liability');
        $equity = $accountsByType('equity');

        $revenueTotal = $getGroupBalance('revenue', $currTotals);
        $expenseTotal = $getGroupBalance('expense', $currTotals);
        $netIncome = $revenueTotal - $expenseTotal;

        $prevRevenueTotal = $getGroupBalance('revenue', $prevTotals);
        $prevExpenseTotal = $getGroupBalance('expense', $prevTotals);
        $prevNetIncome = $prevRevenueTotal - $prevExpenseTotal;

        $totalAssets = (float)array_sum(array_column($assets, 'balance'));
        $prevTotalAssets = (float)array_sum(array_column($assets, 'prev_balance'));

        $totalLiabilities = (float)array_sum(array_column($liabilities, 'balance'));
        $prevTotalLiabilities = (float)array_sum(array_column($liabilities, 'prev_balance'));

        $totalEquity = (float)array_sum(array_column($equity, 'balance')) + $netIncome;
        $prevTotalEquity = (float)array_sum(array_column($equity, 'prev_balance')) + $prevNetIncome;

        $currentDiscrepancy = round($totalAssets - ($totalLiabilities + $totalEquity), 2);
        $prevDiscrepancy = round($prevTotalAssets - ($prevTotalLiabilities + $prevTotalEquity), 2);

        // Check if there are any posted journal entries where sum(debit) != sum(credit)
        $unbalancedEntries = JournalLine::whereHas('journalEntry', fn($q) => $q->where('status', 'posted')->where('entry_date', '<=', $endDate))
            ->selectRaw('journal_entry_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('journal_entry_id')
            ->havingRaw('ROUND(SUM(debit), 2) != ROUND(SUM(credit), 2)')
            ->with('journalEntry')
            ->get()
            ->map(fn($item) => [
                'id' => $item->journal_entry_id,
                'entry_number' => $item->journalEntry?->entry_number,
                'description' => $item->journalEntry?->description,
                'debit' => (float)$item->total_debit,
                'credit' => (float)$item->total_credit,
                'diff' => (float)abs($item->total_debit - $item->total_credit),
            ])->toArray();

        return [
            'assets' => $assets,
            'total_assets' => $totalAssets,
            'prev_total_assets' => $prevTotalAssets,
            'liabilities' => $liabilities,
            'total_liabilities' => $totalLiabilities,
            'prev_total_liabilities' => $prevTotalLiabilities,
            'equity' => $equity,
            'net_income' => $netIncome,
            'prev_net_income' => $prevNetIncome,
            'total_equity' => $totalEquity,
            'prev_total_equity' => $prevTotalEquity,
            'discrepancy' => $currentDiscrepancy,
            'prev_discrepancy' => $prevDiscrepancy,
            'is_balanced' => abs($currentDiscrepancy) < 0.01 && abs($prevDiscrepancy) < 0.01,
            'unbalanced_entries' => $unbalancedEntries,
            'period' => [
                'year' => $year,
                'month' => $month,
                'type' => $month ? 'monthly' : 'yearly',
                'current_label' => $currentLabel,
                'prev_label' => $prevLabel,
            ],
        ];
    }

    public function getProfitLoss(int $year, ?int $month = null): array
    {
        $startDate = $month ? Carbon::create($year, $month)->startOfMonth() : Carbon::create($year, 1, 1)->startOfDay();
        $endDate = $month ? Carbon::create($year, $month)->endOfMonth() : Carbon::create($year, 12, 31)->endOfDay();

        $getAccountsForPeriod = function (string $type) use ($startDate, $endDate): array {
            $accounts = ChartOfAccount::where('type', $type)->where('is_active', true)->orderBy('code')->get();
            return $accounts->map(function ($acc) use ($startDate, $endDate) {
                $lines = JournalLine::where('chart_of_account_id', $acc->id)
                    ->whereHas('journalEntry', fn($q) => $q->where('status', 'posted')
                        ->whereBetween('entry_date', [$startDate, $endDate]))
                    ->selectRaw('SUM(debit) as d, SUM(credit) as c')
                    ->first();
                $d = $lines->d ?? 0; $c = $lines->c ?? 0;
                $balance = $acc->normal_balance === 'debit' ? $d - $c : $c - $d;
                return ['code' => $acc->code, 'name' => $acc->name, 'balance' => $balance];
            })->filter(fn($a) => $a['balance'] != 0)->values()->toArray();
        };

        $revenues = $getAccountsForPeriod('revenue');
        $expenses = $getAccountsForPeriod('expense');
        $totalRevenue = array_sum(array_column($revenues, 'balance'));
        $totalExpense = array_sum(array_column($expenses, 'balance'));

        return [
            'revenues' => $revenues,
            'total_revenue' => $totalRevenue,
            'expenses' => $expenses,
            'total_expense' => $totalExpense,
            'net_income' => $totalRevenue - $totalExpense,
            'period' => [
                'year' => $year,
                'month' => $month,
                'type' => $month ? 'monthly' : 'yearly',
            ],
        ];
    }

    public function getPhuReport(int $year, ?int $month = null): array
    {
        $startDate = $month ? Carbon::create($year, $month)->startOfMonth() : Carbon::create($year, 1, 1)->startOfDay();
        $endDate = $month ? Carbon::create($year, $month)->endOfMonth() : Carbon::create($year, 12, 31)->endOfDay();

        // 1. Revenue breakdown by unit & Jasmed deduction
        $revenuesQuery = Revenue::where('status', 'posted')
            ->whereBetween('transaction_date', [$startDate, $endDate]);

        $grossRevenue = (float) $revenuesQuery->sum('total_amount');
        $jasmedDoctor = (float) $revenuesQuery->sum('jasmed_doctor');
        $jasmedNurse = (float) $revenuesQuery->sum('jasmed_nurse');
        $totalJasmed = $jasmedDoctor + $jasmedNurse;
        $netOperationalRevenue = $grossRevenue - $totalJasmed;

        // Breakdown by unit
        $revenueByUnit = Revenue::where('status', 'posted')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->selectRaw('unit, SUM(total_amount) as total, SUM(jasmed_doctor) as doc, SUM(jasmed_nurse) as nurse')
            ->groupBy('unit')
            ->get()
            ->map(function ($item) {
                return [
                    'unit' => $item->unit,
                    'label' => match($item->unit) {
                        'outpatient' => 'Rawat Jalan',
                        'inpatient' => 'Rawat Inap',
                        'pharmacy' => 'Farmasi',
                        default => ucfirst($item->unit),
                    },
                    'gross' => (float) $item->total,
                    'jasmed' => (float) ($item->doc + $item->nurse),
                    'net' => (float) ($item->total - ($item->doc + $item->nurse)),
                ];
            })->toArray();

        // 2. Expenses breakdown
        $profitLoss = $this->getProfitLoss($year, $month);
        $expenses = $profitLoss['expenses'];
        $totalExpense = $profitLoss['total_expense'];

        // 3. Operating Surplus / Sisa Hasil Usaha (SHU)
        $shu = $netOperationalRevenue - $totalExpense;

        return [
            'gross_revenue' => $grossRevenue,
            'jasmed_doctor' => $jasmedDoctor,
            'jasmed_nurse' => $jasmedNurse,
            'total_jasmed' => $totalJasmed,
            'net_operational_revenue' => $netOperationalRevenue,
            'revenue_by_unit' => $revenueByUnit,
            'expenses' => $expenses,
            'total_expense' => $totalExpense,
            'shu' => $shu,
            'period' => [
                'year' => $year,
                'month' => $month,
                'type' => $month ? 'monthly' : 'yearly',
            ],
        ];
    }

    public function getExpenseJournalDetail(array $filters): array
    {
        $query = JournalLine::with(['journalEntry.postedBy', 'journalEntry.expense', 'account'])
            ->whereHas('account', fn($q) => $q->where('type', 'expense'))
            ->whereHas('journalEntry', function($q) use ($filters) {
                if (!empty($filters['status'])) {
                    $q->where('status', $filters['status']);
                }
                if (!empty($filters['date_from'])) {
                    $q->where('entry_date', '>=', $filters['date_from']);
                }
                if (!empty($filters['date_to'])) {
                    $q->where('entry_date', '<=', $filters['date_to']);
                }
                if (!empty($filters['search'])) {
                    $search = $filters['search'];
                    $q->where(function($sub) use ($search) {
                        $sub->where('description', 'like', "%{$search}%")
                            ->orWhere('reference_number', 'like', "%{$search}%");
                    });
                }
            });

        if (!empty($filters['account_id'])) {
            $query->where('chart_of_account_id', $filters['account_id']);
        }

        $allLines = (clone $query)->get();
        $totalAmount = (float) $allLines->sum('debit');

        $byAccountMap = [];
        $dailyMap = [];

        foreach ($allLines as $line) {
            $accId = $line->chart_of_account_id;
            if (!isset($byAccountMap[$accId])) {
                $byAccountMap[$accId] = [
                    'account_id' => $accId,
                    'account_code' => $line->account->code ?? '-',
                    'account_name' => $line->account->name ?? '-',
                    'total' => 0,
                    'count' => 0,
                ];
            }
            $byAccountMap[$accId]['total'] += (float)$line->debit;
            $byAccountMap[$accId]['count'] += 1;

            $dateStr = $line->journalEntry?->entry_date ? $line->journalEntry->entry_date->format('Y-m-d') : null;
            if ($dateStr) {
                if (!isset($dailyMap[$dateStr])) {
                    $cDate = Carbon::parse($dateStr);
                    $dailyMap[$dateStr] = [
                        'date' => $dateStr,
                        'label' => $cDate->translatedFormat('d M'),
                        'full_label' => $cDate->translatedFormat('d F Y'),
                        'total' => 0,
                        'count' => 0,
                    ];
                }
                $dailyMap[$dateStr]['total'] += (float)$line->debit;
                $dailyMap[$dateStr]['count'] += 1;
            }
        }

        $byAccount = array_values($byAccountMap);
        usort($byAccount, fn($a, $b) => strcmp($a['account_code'], $b['account_code']));

        $palette = ['#EF4444', '#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#06B6D4', '#6366F1', '#14B8A6', '#64748B'];
        foreach ($byAccount as $idx => &$accItem) {
            $accItem['percentage'] = $totalAmount > 0 ? round(($accItem['total'] / $totalAmount) * 100, 1) : 0;
            $accItem['color'] = $palette[$idx % count($palette)];
        }
        unset($accItem);

        $dailySeries = array_values($dailyMap);
        usort($dailySeries, fn($a, $b) => strcmp($a['date'], $b['date']));

        $lines = $query->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->orderBy('journal_entries.entry_date', 'desc')
            ->select('journal_lines.*')
            ->paginate(25)
            ->withQueryString();

        $expenseAccounts = ChartOfAccount::where('type', 'expense')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);

        return [
            'lines' => $lines,
            'summary' => [
                'total_amount' => $totalAmount,
                'count_entries' => $allLines->pluck('journal_entry_id')->unique()->count(),
                'count_lines' => $allLines->count(),
                'by_account' => $byAccount,
                'daily_series' => $dailySeries,
            ],
            'expense_accounts' => $expenseAccounts,
            'filters' => $filters,
        ];
    }
}

