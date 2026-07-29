<?php
namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Expense;
use App\Models\PettyCashRequest;
use App\Models\Revenue;
use App\Services\AccountingService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private AccountingService $accounting) {}

    public function index(): Response
    {
        $selectedMonth = (int) request('month', now()->month);
        $selectedYear = (int) request('year', now()->year);

        $targetDate = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1);
        $daysInMonth = $targetDate->daysInMonth;

        $startOfMonth = $targetDate->copy()->startOfMonth();
        $endOfMonth = $targetDate->copy()->endOfMonth();

        $revenueThisMonth = Revenue::where('status', 'posted')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        $expenseThisMonth = Expense::where('status', 'posted')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        // Fetch daily revenues and expenses for the selected month
        $dailyRevenuesRaw = Revenue::where('status', 'posted')
            ->whereYear('transaction_date', $selectedYear)
            ->whereMonth('transaction_date', $selectedMonth)
            ->selectRaw('DATE(transaction_date) as date, SUM(total_amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date')
            ->toArray();

        $dailyExpensesRaw = Expense::where('status', 'posted')
            ->whereYear('transaction_date', $selectedYear)
            ->whereMonth('transaction_date', $selectedMonth)
            ->selectRaw('DATE(transaction_date) as date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date')
            ->toArray();

        $dailyChart = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = sprintf('%04d-%02d-%02d', $selectedYear, $selectedMonth, $d);
            $rev = (float) ($dailyRevenuesRaw[$dateStr] ?? 0);
            $exp = (float) ($dailyExpensesRaw[$dateStr] ?? 0);

            $dailyChart[] = [
                'day' => $d,
                'date_label' => sprintf('%02d %s', $d, $targetDate->shortMonthName),
                'date' => $dateStr,
                'revenue' => $rev,
                'expense' => $exp,
                'net_income' => $rev - $exp,
            ];
        }

        // Available months dropdown options (last 6 months)
        $monthOptions = [];
        for ($i = 5; $i >= 0; $i--) {
            $mDate = now()->subMonths($i);
            $monthOptions[] = [
                'month' => $mDate->month,
                'year' => $mDate->year,
                'label' => $mDate->translatedFormat('F Y'),
            ];
        }

        return Inertia::render('Dashboard', [
            'stats' => [
                'revenue_this_month' => (float) $revenueThisMonth,
                'expense_this_month' => (float) $expenseThisMonth,
                'net_income_this_month' => (float) ($revenueThisMonth - $expenseThisMonth),
                'total_employees' => Employee::where('is_active', true)->count(),
                'pending_petty_cash' => PettyCashRequest::where('status', 'pending')->count(),
                'unposted_revenues' => Revenue::where('status', 'draft')->count(),
                'selected_month' => $selectedMonth,
                'selected_year' => $selectedYear,
                'selected_month_label' => $targetDate->translatedFormat('F Y'),
            ],
            'daily_chart' => $dailyChart,
            'month_options' => $monthOptions,
            'recent_revenues' => Revenue::with('createdBy')->latest()->take(5)->get(),
            'recent_expenses' => Expense::with('createdBy')->latest()->take(5)->get(),
        ]);
    }
}
