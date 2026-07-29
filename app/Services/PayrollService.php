<?php
namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\ChartOfAccount;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollService
{
    public function __construct(
        private AccountingService $accounting
    ) {}

    public function createOrGetPeriod(int $month, int $year): PayrollPeriod
    {
        $months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        $lastDayOfMonth = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        return PayrollPeriod::firstOrCreate(
            ['period_month' => $month, 'period_year' => $year],
            [
                'name' => 'Gaji ' . $months[$month] . ' ' . $year,
                'payment_date' => $lastDayOfMonth,
                'status' => 'draft',
                'created_by' => Auth::id()
            ]
        );
    }

    public function generatePayroll(PayrollPeriod $period): void
    {
        if (!in_array($period->status, ['draft', 'processing'])) {
            throw new \LogicException('Periode tidak dalam status yang dapat di-generate.');
        }

        DB::transaction(function () use ($period) {
            $period->update(['status' => 'processing']);
            $employees = Employee::where('is_active', true)->get();

            foreach ($employees as $employee) {
                $this->calculatePayrollItem($period, $employee);
            }

            // Recalculate totals
            $items = $period->items()->get();
            $period->update([
                'total_gross' => $items->sum('gross_salary'),
                'total_deduction' => $items->sum('total_deduction'),
                'total_net' => $items->sum('net_salary'),
            ]);
        });
    }

    public function calculatePayrollItem(PayrollPeriod $period, Employee $employee): PayrollItem
    {
        $startDate = Carbon::create($period->period_year, $period->period_month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $workingDays = $this->getWorkingDays($startDate, $endDate);

        // Attendance data
        $attendances = AttendanceRecord::where('employee_id', $employee->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        $presentDays = $attendances->where('attendance_status', 'present')->count();
        $nightShifts = $attendances->filter(fn($a) => $a->workShift?->is_night_shift)->count();
        $nightShiftAllowancePerShift = $attendances->filter(fn($a) => $a->workShift?->is_night_shift)
            ->first()?->workShift?->night_shift_allowance ?? 0;
        $lateDeduction = $attendances->sum('late_deduction');

        // Earnings
        $basicSalary = $employee->basic_salary;
        $positionAllowance = $employee->position_allowance;
        $shiftAllowance = $nightShifts * $nightShiftAllowancePerShift;
        $medicalIncentive = 0; // Set by Finance separately
        $grossSalary = $basicSalary + $positionAllowance + $shiftAllowance + $medicalIncentive;

        // Deductions
        $bpjsKes = round($basicSalary * ($employee->bpjs_kes_employee_pct / 100), 2);
        $bpjsJht = round($basicSalary * ($employee->bpjs_tk_jht_employee_pct / 100), 2);
        $bpjsJp = round($basicSalary * ($employee->bpjs_tk_jp_employee_pct / 100), 2);
        $totalDeduction = $bpjsKes + $bpjsJht + $bpjsJp + $lateDeduction;
        $netSalary = $grossSalary - $totalDeduction;

        return PayrollItem::updateOrCreate(
            ['payroll_period_id' => $period->id, 'employee_id' => $employee->id],
            [
                'basic_salary' => $basicSalary,
                'position_allowance' => $positionAllowance,
                'shift_allowance' => $shiftAllowance,
                'medical_incentive' => $medicalIncentive,
                'gross_salary' => $grossSalary,
                'bpjs_kes_deduction' => $bpjsKes,
                'bpjs_jht_deduction' => $bpjsJht,
                'bpjs_jp_deduction' => $bpjsJp,
                'late_deduction' => $lateDeduction,
                'total_deduction' => $totalDeduction,
                'net_salary' => $netSalary,
                'working_days' => $workingDays,
                'present_days' => $presentDays,
                'night_shifts' => $nightShifts,
            ]
        );
    }

    public function finalizePayroll(PayrollPeriod $period): void
    {
        if ($period->status !== 'processing') {
            throw new \LogicException('Payroll harus dalam status processing untuk difinalisasi.');
        }

        DB::transaction(function () use ($period) {
            // Auto-journal: Debit Beban Gaji, Credit Hutang Gaji & Hutang BPJS
            $salaryExpenseAccount = ChartOfAccount::where('code', '5-3001')->firstOrFail();
            $salaryPayableAccount = ChartOfAccount::where('code', '2-3001')->firstOrFail();
            $bpjsKesPayableAccount = ChartOfAccount::where('code', '2-4001')->firstOrFail();
            $bpjsTkPayableAccount = ChartOfAccount::where('code', '2-4002')->firstOrFail();

            $items = $period->items()->get();
            $bpjsKesDeduction = $items->sum('bpjs_kes_deduction');
            $bpjsTkDeduction = $items->sum('bpjs_jht_deduction') + $items->sum('bpjs_jp_deduction') + $items->sum('late_deduction');

            $lines = [
                ['account_id' => $salaryExpenseAccount->id, 'description' => "Beban Gaji {$period->name}", 'debit' => $period->total_gross, 'credit' => 0],
                ['account_id' => $salaryPayableAccount->id, 'description' => "Hutang Gaji {$period->name}", 'debit' => 0, 'credit' => $period->total_net],
            ];

            if ($bpjsKesDeduction > 0) {
                $lines[] = ['account_id' => $bpjsKesPayableAccount->id, 'description' => "Hutang BPJS Kes {$period->name}", 'debit' => 0, 'credit' => $bpjsKesDeduction];
            }

            if ($bpjsTkDeduction > 0) {
                $lines[] = ['account_id' => $bpjsTkPayableAccount->id, 'description' => "Hutang BPJS TK {$period->name}", 'debit' => 0, 'credit' => $bpjsTkDeduction];
            }

            $entry = $this->accounting->createJournalEntry(
                $lines,
                "Payroll {$period->name}",
                'Payroll',
                $period
            );
            $this->accounting->postEntry($entry);

            $period->update([
                'status' => 'finalized',
                'finalized_by' => Auth::id(),
                'finalized_at' => now(),
                'journal_entry_id' => $entry->id,
            ]);
        });
    }

    private function getWorkingDays(Carbon $start, Carbon $end): int
    {
        $days = 0;
        $current = $start->copy();
        while ($current->lte($end)) {
            if (!$current->isWeekend()) $days++;
            $current->addDay();
        }
        return $days;
    }
}
