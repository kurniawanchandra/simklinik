<?php
namespace App\Http\Controllers;

use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Barryvdh\DomPDF\Facade\Pdf;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $service) {}

    public function index(): Response
    {
        $periods = PayrollPeriod::withCount('items')
            ->orderByDesc('period_year')->orderByDesc('period_month')
            ->paginate(12);

        return Inertia::render('HR/Payroll/Index', ['periods' => $periods]);
    }

    public function generate(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2020|max:2099',
        ]);
        $period = $this->service->createOrGetPeriod($data['month'], $data['year']);
        $this->service->generatePayroll($period);
        return redirect()->route('payroll.show', $period)->with('success', 'Payroll berhasil di-generate.');
    }

    public function show(PayrollPeriod $payroll): Response
    {
        $payroll->load(['items.employee', 'createdBy']);
        return Inertia::render('HR/Payroll/Show', ['period' => $payroll]);
    }

    public function finalize(PayrollPeriod $payroll): \Illuminate\Http\RedirectResponse
    {
        $this->service->finalizePayroll($payroll);
        return redirect()->route('payroll.show', $payroll)->with('success', 'Payroll berhasil difinalisasi dan jurnal ter-generate.');
    }

    public function printPayslip(PayrollItem $payrollItem): mixed
    {
        $payrollItem->load(['employee', 'payrollPeriod']);
        $pdf = Pdf::loadView('pdf.payslip', ['item' => $payrollItem])
            ->setPaper('a5', 'portrait');
        return $pdf->download("Slip-Gaji-{$payrollItem->employee->name}-{$payrollItem->payrollPeriod->name}.pdf");
    }
}
