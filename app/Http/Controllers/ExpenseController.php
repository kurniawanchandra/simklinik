<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\PettyCashRequest;
use App\Services\ExpenseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $service) {}

    public function index(Request $request): Response
    {
        $expenses = Expense::with(['account', 'createdBy'])
            ->when($request->search, fn($q) => $q->where('reference_number', 'like', "%{$request->search}%")
                ->orWhere('description', 'like', "%{$request->search}%"))
            ->when($request->category, fn($q) => $q->where('expense_category', $request->category))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->where('transaction_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->where('transaction_date', '<=', $request->date_to))
            ->latest('transaction_date')
            ->paginate(20)
            ->withQueryString();

        // Prepare Expense Chart & Analytics Data
        $chartQuery = Expense::where('status', 'posted')
            ->when($request->category, fn($q) => $q->where('expense_category', $request->category));

        if ($request->date_from && $request->date_to) {
            $chartQuery->whereBetween('transaction_date', [$request->date_from, $request->date_to]);
            $periodLabel = Carbon::parse($request->date_from)->translatedFormat('d M Y') . ' - ' . Carbon::parse($request->date_to)->translatedFormat('d M Y');
        } elseif ($request->date_from) {
            $chartQuery->where('transaction_date', '>=', $request->date_from);
            $periodLabel = 'Mulai ' . Carbon::parse($request->date_from)->translatedFormat('d M Y');
        } elseif ($request->date_to) {
            $chartQuery->where('transaction_date', '<=', $request->date_to);
            $periodLabel = 'Hingga ' . Carbon::parse($request->date_to)->translatedFormat('d M Y');
        } else {
            // Default to current month or latest available period
            $chartQuery->whereMonth('transaction_date', now()->month)
                ->whereYear('transaction_date', now()->year);
            $periodLabel = now()->translatedFormat('F Y');
        }

        $postedExpenses = $chartQuery->get();

        // 1. Daily / Timeline Expense Line Chart Series
        $dailyGrouped = $postedExpenses->groupBy(fn($e) => $e->transaction_date->format('Y-m-d'));
        $dailyChart = [];

        foreach ($dailyGrouped as $dateStr => $items) {
            $cDate = Carbon::parse($dateStr);
            $dailyChart[] = [
                'date' => $dateStr,
                'label' => $cDate->translatedFormat('d M'),
                'full_label' => $cDate->translatedFormat('d F Y'),
                'total' => (float) $items->sum('amount'),
                'count' => $items->count(),
            ];
        }

        // Sort by date ascending
        usort($dailyChart, fn($a, $b) => strcmp($a['date'], $b['date']));

        // 2. Category Distribution Chart Data
        $categoryLabelsMap = [
            'medicine' => 'Obat-obatan',
            'bmhp' => 'BMHP / Medis',
            'operational' => 'Operasional',
            'maintenance' => 'Maintenance Alkes',
            'salary' => 'Gaji & HR',
            'other' => 'Lain-lain',
        ];

        $categoryColorsMap = [
            'medicine' => '#EF4444',     // Red
            'bmhp' => '#F97316',         // Orange
            'operational' => '#3B82F6',  // Blue
            'maintenance' => '#8B5CF6',  // Violet
            'salary' => '#10B981',       // Emerald
            'other' => '#64748B',        // Slate
        ];

        $totalPostedSum = (float) $postedExpenses->sum('amount');
        $categoryGrouped = $postedExpenses->groupBy('expense_category');
        $categoryChart = [];

        foreach ($categoryGrouped as $catKey => $items) {
            $catTotal = (float) $items->sum('amount');
            $categoryChart[] = [
                'category' => $catKey,
                'label' => $categoryLabelsMap[$catKey] ?? ucfirst($catKey),
                'total' => $catTotal,
                'count' => $items->count(),
                'percentage' => $totalPostedSum > 0 ? round(($catTotal / $totalPostedSum) * 100, 1) : 0,
                'color' => $categoryColorsMap[$catKey] ?? '#0D9488',
            ];
        }

        // Sort category chart by total amount desc
        usort($categoryChart, fn($a, $b) => $b['total'] <=> $a['total']);

        $highestCategory = count($categoryChart) > 0 ? $categoryChart[0] : null;

        return Inertia::render('Expense/Index', [
            'expenses' => $expenses,
            'filters' => $request->only(['search', 'category', 'status', 'date_from', 'date_to']),
            'accounts' => ChartOfAccount::where('type', 'expense')->active()->orderBy('code')->get(['id', 'code', 'name']),
            'chart' => [
                'daily' => $dailyChart,
                'category' => $categoryChart,
                'summary' => [
                    'total_posted' => $totalPostedSum,
                    'total_draft' => (float) Expense::where('status', 'draft')->sum('amount'),
                    'total_count' => $postedExpenses->count(),
                    'avg_per_trans' => $postedExpenses->count() > 0 ? round($totalPostedSum / $postedExpenses->count(), 0) : 0,
                    'highest_category' => $highestCategory,
                    'period_label' => $periodLabel,
                ],
            ],
        ]);
    }

    public function guide(): Response
    {
        $accounts = ChartOfAccount::where('type', 'expense')->orderBy('code')->get(['id', 'code', 'name', 'normal_balance', 'is_active']);

        $summary = [
            'total_this_month' => Expense::whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year)->where('status', 'posted')->sum('amount'),
            'count_this_month' => Expense::whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year)->count(),
            'category_totals' => Expense::whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year)->where('status', 'posted')
                ->selectRaw('expense_category, SUM(amount) as total, COUNT(*) as count')
                ->groupBy('expense_category')
                ->get(),
            'petty_cash_pending' => PettyCashRequest::where('status', 'pending')->count(),
            'petty_cash_disbursed_this_month' => PettyCashRequest::where('status', 'disbursed')->whereMonth('updated_at', now()->month)->whereYear('updated_at', now()->year)->sum('amount'),
        ];

        return Inertia::render('Expense/Guide', [
            'accounts' => $accounts,
            'summary' => $summary,
        ]);
    }

    public function store(StoreExpenseRequest $request): \Illuminate\Http\RedirectResponse
    {
        $expense = $this->service->createExpense($request->validated());
        return redirect()->route('expenses.index')->with('success', "Pengeluaran {$expense->reference_number} berhasil disimpan.");
    }

    public function update(Request $request, Expense $expense): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'expense_category' => 'required|string',
            'vendor_name' => 'nullable|string|max:255',
            'chart_of_account_id' => 'nullable|exists:chart_of_accounts,id',
            'description' => 'required|string|max:500',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|in:cash,transfer,petty_cash',
            'receipt_number' => 'nullable|string|max:100',
            'password' => $expense->status === 'posted' ? 'required|string' : 'nullable|string',
        ]);

        if ($expense->status === 'posted') {
            if (!Hash::check($request->password, $request->user()->password)) {
                return back()->withErrors(['password' => 'Password konfirmasi salah. Edit pengeluaran yang sudah di-post dibatalkan.']);
            }
        }

        $this->service->updateExpense($expense, $data);

        return redirect()->route('expenses.index')->with('success', "Pengeluaran {$expense->reference_number} berhasil diperbarui.");
    }

    public function post(Expense $expense): \Illuminate\Http\RedirectResponse
    {
        $this->service->postExpense($expense);
        return back()->with('success', "Pengeluaran berhasil di-post.");
    }

    public function destroy(Expense $expense): \Illuminate\Http\RedirectResponse
    {
        if ($expense->journal_entry_id) {
            \App\Models\JournalEntry::where('id', $expense->journal_entry_id)->delete();
        }
        $expense->delete();
        return redirect()->route('expenses.index')->with('success', "Pengeluaran {$expense->reference_number} berhasil dihapus.");
    }

    // Petty Cash
    public function pettyCashIndex(Request $request): Response
    {
        $requests = PettyCashRequest::with(['requestedBy', 'reviewedBy', 'disbursedBy', 'account'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()->paginate(20)->withQueryString();

        return Inertia::render('Expense/PettyCash', [
            'pettyCashRequests' => $requests,
            'filters' => $request->only('status'),
            'accounts' => ChartOfAccount::where('type', 'expense')->active()->orderBy('code')->get(['id', 'code', 'name']),
            'canApprove' => $request->user()->can('approve petty cash'),
        ]);
    }

    public function pettyCashStore(Request $request): \Illuminate\Http\RedirectResponse
    {
        return back()->with('error', 'Fitur Pengajuan Kas Kecil saat ini sedang dinonaktifkan.');
    }

    public function pettyCashApprove(PettyCashRequest $pettyCash, Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('approve petty cash');
        $this->service->approvePettyCash($pettyCash, $request->notes ?? '');
        return back()->with('success', 'Pengajuan kas kecil disetujui.');
    }

    public function pettyCashReject(PettyCashRequest $pettyCash, Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('approve petty cash');
        $data = $request->validate(['notes' => 'required|string|max:500']);
        $this->service->rejectPettyCash($pettyCash, $data['notes']);
        return back()->with('success', 'Pengajuan kas kecil ditolak.');
    }

    public function pettyCashDisburse(PettyCashRequest $pettyCash): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('disburse petty cash');
        $this->service->disbursePettyCash($pettyCash);
        return back()->with('success', 'Kas kecil berhasil dicairkan dan jurnal ter-generate.');
    }
}
