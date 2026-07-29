<?php
namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PettyCashRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(
        private AccountingService $accounting,
        private ReferenceNumberService $refService
    ) {}

    public function createExpense(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $refNumber = $this->refService->generate('EXP', 'expenses');
            return Expense::create([
                ...$data,
                'reference_number' => $refNumber,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
        });
    }

    public function postExpense(Expense $expense): void
    {
        if ($expense->status !== 'draft') {
            throw new \LogicException('Hanya pengeluaran berstatus draft yang dapat di-post.');
        }

        DB::transaction(function () use ($expense) {
            $creditAccount = $this->getPaymentAccount($expense->payment_method);
            $debitAccount = $expense->chart_of_account_id
                ? ChartOfAccount::findOrFail($expense->chart_of_account_id)
                : $this->getDefaultExpenseAccount($expense->expense_category);

            $entry = $this->accounting->createJournalEntry(
                [
                    ['account_id' => $debitAccount->id, 'description' => $expense->description, 'debit' => $expense->amount, 'credit' => 0],
                    ['account_id' => $creditAccount->id, 'description' => $expense->description, 'debit' => 0, 'credit' => $expense->amount],
                ],
                "Pengeluaran {$expense->category_label} - {$expense->reference_number}",
                'Expense',
                $expense,
                $expense->transaction_date
            );
            $this->accounting->postEntry($entry);
            $expense->update(['status' => 'posted', 'journal_entry_id' => $entry->id]);
        });
    }

    public function updateExpense(Expense $expense, array $data): Expense
    {
        return DB::transaction(function () use ($expense, $data) {
            $expense->update([
                'transaction_date' => $data['transaction_date'] ?? $expense->transaction_date,
                'expense_category' => $data['expense_category'] ?? $expense->expense_category,
                'vendor_name' => $data['vendor_name'] ?? $expense->vendor_name,
                'chart_of_account_id' => $data['chart_of_account_id'] ?? $expense->chart_of_account_id,
                'description' => $data['description'] ?? $expense->description,
                'amount' => $data['amount'] ?? $expense->amount,
                'payment_method' => $data['payment_method'] ?? $expense->payment_method,
                'receipt_number' => $data['receipt_number'] ?? $expense->receipt_number,
            ]);

            if ($expense->status === 'posted') {
                $entry = JournalEntry::find($expense->journal_entry_id)
                    ?? JournalEntry::where('source_type', 'Expense')->where('source_id', $expense->id)->first();

                if ($entry) {
                    $debitAccount = $expense->chart_of_account_id
                        ? ChartOfAccount::find($expense->chart_of_account_id)
                        : $this->getDefaultExpenseAccount($expense->expense_category);
                    $creditAccount = $this->getPaymentAccount($expense->payment_method);

                    $entry->update([
                        'entry_date' => $expense->transaction_date,
                        'description' => "Pengeluaran {$expense->category_label} - {$expense->reference_number}",
                    ]);

                    JournalLine::where('journal_entry_id', $entry->id)
                        ->where('debit', '>', 0)
                        ->update([
                            'chart_of_account_id' => $debitAccount->id,
                            'description' => $expense->description,
                            'debit' => $expense->amount,
                        ]);

                    JournalLine::where('journal_entry_id', $entry->id)
                        ->where('credit', '>', 0)
                        ->update([
                            'chart_of_account_id' => $creditAccount->id,
                            'description' => $expense->description,
                            'credit' => $expense->amount,
                        ]);
                }
            }

            return $expense;
        });
    }

    public function approvePettyCash(PettyCashRequest $request, string $notes = ''): void
    {
        if ($request->status !== 'pending') throw new \LogicException('Request tidak dalam status pending.');
        $request->update(['status' => 'approved', 'reviewed_by' => Auth::id(), 'reviewed_at' => now(), 'review_notes' => $notes]);
    }

    public function rejectPettyCash(PettyCashRequest $request, string $notes): void
    {
        if ($request->status !== 'pending') throw new \LogicException('Request tidak dalam status pending.');
        $request->update(['status' => 'rejected', 'reviewed_by' => Auth::id(), 'reviewed_at' => now(), 'review_notes' => $notes]);
    }

    public function disbursePettyCash(PettyCashRequest $request): Expense
    {
        if ($request->status !== 'approved') throw new \LogicException('Request belum di-approve.');

        return DB::transaction(function () use ($request) {
            $cat = in_array($request->category, ['medicine', 'bmhp', 'operational', 'maintenance', 'salary', 'other'])
                ? $request->category
                : 'operational';

            $expense = $this->createExpense([
                'transaction_date' => now()->toDateString(),
                'expense_category' => $cat,
                'chart_of_account_id' => $request->chart_of_account_id,
                'description' => 'Kas Kecil: ' . $request->purpose,
                'amount' => $request->amount,
                'payment_method' => 'petty_cash',
            ]);
            $this->postExpense($expense);
            $request->update([
                'status' => 'disbursed',
                'disbursed_by' => Auth::id(),
                'disbursed_at' => now(),
                'expense_id' => $expense->id,
            ]);
            return $expense;
        });
    }

    private function getPaymentAccount(string $method): ChartOfAccount
    {
        return match($method) {
            'cash' => ChartOfAccount::where('code', '1-1001')->firstOrFail(),
            'transfer' => ChartOfAccount::where('code', '1-1002')->firstOrFail(),
            'petty_cash' => ChartOfAccount::where('code', '1-1005')->firstOrFail(),
            default => ChartOfAccount::where('code', '1-1001')->firstOrFail(),
        };
    }

    private function getDefaultExpenseAccount(string $category): ChartOfAccount
    {
        $mapping = [
            'medicine' => '5-1001',
            'bmhp' => '5-1002',
            'operational' => '5-9001',
            'maintenance' => '5-2002',
            'salary' => '5-3001',
            'other' => '5-9001',
        ];
        return ChartOfAccount::where('code', $mapping[$category] ?? '5-9001')->first()
            ?? ChartOfAccount::where('type', 'expense')->firstOrFail();
    }
}
