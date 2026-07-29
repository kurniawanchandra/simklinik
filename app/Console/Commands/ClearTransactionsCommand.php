<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Revenue;
use App\Models\Expense;
use App\Models\PettyCashRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollItem;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\AttendanceRecord;

class ClearTransactionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:clear-transactions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus seluruh data transaksi dummy/testing (Pendapatan, Pengeluaran, Kas Kecil, Payroll, Jurnal) tanpa menghapus Master Data dan User';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memulai penghapusan data transaksi...');

        DB::transaction(function () {
            // Nonaktifkan foreign key checks
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = OFF;');
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
            }

            // Hapus data transaksi sesuai urutan relasi
            $journalLinesCount = JournalLine::query()->delete();
            $this->info("- Hapus Journal Lines: {$journalLinesCount} baris");

            $journalEntriesCount = JournalEntry::query()->delete();
            $this->info("- Hapus Journal Entries: {$journalEntriesCount} baris");

            $payrollItemsCount = PayrollItem::query()->delete();
            $this->info("- Hapus Payroll Items: {$payrollItemsCount} baris");

            $payrollPeriodsCount = PayrollPeriod::query()->delete();
            $this->info("- Hapus Payroll Periods: {$payrollPeriodsCount} baris");

            $attendanceCount = AttendanceRecord::query()->delete();
            $this->info("- Hapus Attendance Records: {$attendanceCount} baris");

            $pettyCashCount = PettyCashRequest::query()->delete();
            $this->info("- Hapus Petty Cash Requests: {$pettyCashCount} baris");

            $expensesCount = Expense::query()->delete();
            $this->info("- Hapus Expenses: {$expensesCount} baris");

            $revenuesCount = Revenue::query()->delete();
            $this->info("- Hapus Revenues: {$revenuesCount} baris");

            // Reset sqlite sequence jika menggunakan SQLite
            if (DB::getDriverName() === 'sqlite') {
                DB::statement("DELETE FROM sqlite_sequence WHERE name IN ('revenues', 'expenses', 'petty_cash_requests', 'payroll_periods', 'payroll_items', 'journal_entries', 'journal_lines', 'attendance_records');");
                DB::statement('PRAGMA foreign_keys = ON;');
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
            }
        });

        $this->info('Berhasil menghapus seluruh data transaksi. Master Data & User tetap tersimpan dengan aman.');

        return Command::SUCCESS;
    }
}
