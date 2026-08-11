<?php
namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountingController extends Controller
{
    private array $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    public function __construct(private AccountingService $service) {}

    public function coaIndex(): Response
    {
        $accounts = ChartOfAccount::with('children')->whereNull('parent_id')->orderBy('code')->get();
        return Inertia::render('Accounting/CoA/Index', ['accounts' => $accounts]);
    }

    public function journalIndex(Request $request): Response
    {
        $entries = JournalEntry::with(['lines.account', 'postedBy'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reference_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('source_type', 'like', "%{$search}%")
                        ->orWhereHas('lines.account', function ($a) use ($search) {
                            $a->where('name', 'like', "%{$search}%")
                              ->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->source_type, fn($q) => $q->where('source_type', $request->source_type))
            ->when($request->date_from, fn($q) => $q->where('entry_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->where('entry_date', '<=', $request->date_to))
            ->latest('entry_date')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'type', 'normal_balance']);

        return Inertia::render('Accounting/Journals/Index', [
            'entries' => $entries,
            'filters' => $request->only(['search', 'status', 'source_type', 'date_from', 'date_to']),
            'accounts' => $accounts,
        ]);
    }

    public function storeJournal(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => 'required|date',
            'description' => 'required|string|max:500',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:chart_of_accounts,id',
            'lines.*.debit' => 'required|numeric|min:0',
            'lines.*.credit' => 'required|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:255',
        ]);

        $totalDebit = array_sum(array_column($data['lines'], 'debit'));
        $totalCredit = array_sum(array_column($data['lines'], 'credit'));

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->with('error', "Jurnal tidak seimbang (Unbalanced)! Total Debit: Rp " . number_format($totalDebit) . ", Total Kredit: Rp " . number_format($totalCredit));
        }

        $entry = $this->service->createJournalEntry(
            $data['lines'],
            $data['description'],
            'Manual',
            null,
            \Carbon\Carbon::parse($data['entry_date'])
        );
        $this->service->postEntry($entry);

        return redirect()->route('accounting.journals')->with('success', "Jurnal {$entry->reference_number} berhasil disimpan dan di-post.");
    }

    public function updateJournal(Request $request, JournalEntry $journalEntry): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => 'required|date',
            'description' => 'required|string|max:500',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:chart_of_accounts,id',
            'lines.*.debit' => 'required|numeric|min:0',
            'lines.*.credit' => 'required|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:255',
        ]);

        $totalDebit = array_sum(array_column($data['lines'], 'debit'));
        $totalCredit = array_sum(array_column($data['lines'], 'credit'));

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->with('error', "Jurnal tidak seimbang (Unbalanced)! Total Debit: Rp " . number_format($totalDebit) . ", Total Kredit: Rp " . number_format($totalCredit));
        }

        $this->service->updateJournalEntry(
            $journalEntry,
            $data['lines'],
            $data['description'],
            \Carbon\Carbon::parse($data['entry_date'])
        );

        return redirect()->route('accounting.journals')->with('success', "Jurnal {$journalEntry->reference_number} berhasil diperbarui.");
    }

    public function destroyJournal(JournalEntry $journalEntry): \Illuminate\Http\RedirectResponse
    {
        $ref = $journalEntry->reference_number;
        $this->service->deleteJournalEntry($journalEntry);

        return redirect()->route('accounting.journals')->with('success', "Jurnal {$ref} berhasil dihapus.");
    }

    public function balanceSheet(Request $request): Response
    {
        $periodType = $request->input('period_type', 'monthly');
        $year = $request->integer('year', now()->year);
        $month = $periodType === 'yearly' ? null : $request->integer('month', now()->month);

        $data = $this->service->getBalanceSheet($year, $month);
        return Inertia::render('Accounting/Reports/BalanceSheet', $data);
    }

    public function printBalanceSheet(Request $request)
    {
        $periodType = $request->input('period_type', 'monthly');
        $year = $request->integer('year', now()->year);
        $month = $periodType === 'yearly' ? null : $request->integer('month', now()->month);

        $report = $this->service->getBalanceSheet($year, $month);
        $pdf = Pdf::loadView('pdf.balance_sheet', [
            'report' => $report,
            'months' => $this->months,
        ])->setPaper('a4', 'portrait');

        $periodStr = $periodType === 'yearly' ? "Tahun-{$year}" : "Bulan-{$month}-{$year}";
        return $pdf->stream("Laporan-Neraca-{$periodStr}.pdf");
    }

    public function profitLoss(Request $request): Response
    {
        $periodType = $request->input('period_type', 'monthly');
        $year = $request->integer('year', now()->year);
        $month = $periodType === 'yearly' ? null : $request->integer('month', now()->month);

        $data = $this->service->getProfitLoss($year, $month);
        return Inertia::render('Accounting/Reports/ProfitLoss', $data);
    }

    public function printProfitLoss(Request $request)
    {
        $periodType = $request->input('period_type', 'monthly');
        $year = $request->integer('year', now()->year);
        $month = $periodType === 'yearly' ? null : $request->integer('month', now()->month);

        $report = $this->service->getProfitLoss($year, $month);
        $pdf = Pdf::loadView('pdf.profit_loss', [
            'report' => $report,
            'months' => $this->months,
        ])->setPaper('a4', 'portrait');

        $periodStr = $periodType === 'yearly' ? "Tahun-{$year}" : "Bulan-{$month}-{$year}";
        return $pdf->stream("Laporan-Laba-Rugi-{$periodStr}.pdf");
    }

    public function trialBalance(Request $request): Response
    {
        $year = $request->integer('year', now()->year);
        $month = $request->integer('month', now()->month);
        $data = $this->service->getTrialBalance($year, $month);
        return Inertia::render('Accounting/Reports/TrialBalance', ['rows' => $data, 'period' => compact('year', 'month')]);
    }

    public function phuReport(Request $request): Response
    {
        $periodType = $request->input('period_type', 'monthly');
        $year = $request->integer('year', now()->year);
        $month = $periodType === 'yearly' ? null : $request->integer('month', now()->month);

        $data = $this->service->getPhuReport($year, $month);
        return Inertia::render('Accounting/Reports/Phu', $data);
    }

    public function printPhu(Request $request)
    {
        $periodType = $request->input('period_type', 'monthly');
        $year = $request->integer('year', now()->year);
        $month = $periodType === 'yearly' ? null : $request->integer('month', now()->month);

        $allocations = [
            'dev' => $request->float('alloc_dev', 40),
            'owner' => $request->float('alloc_owner', 30),
            'mgmt' => $request->float('alloc_mgmt', 15),
            'emp' => $request->float('alloc_emp', 10),
            'social' => $request->float('alloc_social', 5),
        ];

        $report = $this->service->getPhuReport($year, $month);
        $pdf = Pdf::loadView('pdf.phu', [
            'report' => $report,
            'months' => $this->months,
            'allocations' => $allocations,
        ])->setPaper('a4', 'portrait');

        $periodStr = $periodType === 'yearly' ? "Tahun-{$year}" : "Bulan-{$month}-{$year}";
        return $pdf->stream("Laporan-PHU-{$periodStr}.pdf");
    }

    public function expenseDetail(Request $request): Response
    {
        $filters = $request->only(['search', 'account_id', 'date_from', 'date_to', 'status']);
        $data = $this->service->getExpenseJournalDetail($filters);
        return Inertia::render('Accounting/Reports/ExpenseDetail', $data);
    }

    public function printExpenseDetail(Request $request)
    {
        $filters = $request->only(['search', 'account_id', 'date_from', 'date_to', 'status']);
        $data = $this->service->getExpenseJournalDetail($filters);
        $pdf = Pdf::loadView('pdf.expense_detail', [
            'data' => $data,
            'months' => $this->months,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("Laporan-Detail-Jurnal-Biaya.pdf");
    }
}
