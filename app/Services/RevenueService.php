<?php
namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Revenue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RevenueService
{
    public function __construct(
        private AccountingService $accounting,
        private ReferenceNumberService $refService
    ) {}

    // Split ratio config per unit
    private array $splitRatios = [
        'outpatient' => ['jasmed_doctor' => 0.00, 'jasmed_nurse' => 0.00, 'operational' => 1.00],
        'inpatient'  => ['jasmed_doctor' => 0.00, 'jasmed_nurse' => 0.00, 'operational' => 1.00],
        'pharmacy'   => ['jasmed_doctor' => 0.00, 'jasmed_nurse' => 0.00, 'operational' => 1.00],
        'laboratory' => ['jasmed_doctor' => 0.00, 'jasmed_nurse' => 0.00, 'operational' => 1.00],
    ];

    public function createRevenue(array $data): Revenue
    {
        return DB::transaction(function () use ($data) {
            $refNumber = $this->refService->generate('REV', 'revenues');
            $total = $data['total_amount'];

            // Fetch dynamic ratios from ServiceUnit if available
            $doctorPct = 0.00;
            $nursePct = 0.00;
            $operationalPct = 1.00;

            if (!empty($data['service_unit_id'])) {
                $unitModel = \App\Models\ServiceUnit::find($data['service_unit_id']);
                if ($unitModel) {
                    $doctorPct = $unitModel->jasmed_doctor_pct / 100;
                    $nursePct = $unitModel->jasmed_nurse_pct / 100;
                    $operationalPct = $unitModel->operational_pct / 100;
                }
            } elseif (isset($this->splitRatios[$data['unit']])) {
                $ratios = $this->splitRatios[$data['unit']];
                $doctorPct = $ratios['jasmed_doctor'];
                $nursePct = $ratios['jasmed_nurse'];
                $operationalPct = $ratios['operational'];
            }

            return Revenue::create([
                ...$data,
                'reference_number' => $refNumber,
                'jasmed_doctor' => round($total * $doctorPct, 2),
                'jasmed_nurse' => round($total * $nursePct, 2),
                'operational_revenue' => round($total * $operationalPct, 2),
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
        });
    }

    public function postRevenue(Revenue $revenue): void
    {
        if ($revenue->status !== 'draft') {
            throw new \LogicException('Hanya pendapatan berstatus draft yang dapat di-post.');
        }

        DB::transaction(function () use ($revenue) {
            // Find accounts (use code-based lookup)
            $cashAccount = $this->getAccountByCode($revenue->payment_method);
            $revenueAccount = ChartOfAccount::where('code', '4-1001')->firstOrFail(); // Pendapatan Jasa Medis
            $jasmedDoctorAccount = ChartOfAccount::where('code', '2-2001')->firstOrFail(); // Hutang Jasmed Dokter
            $jasmedNurseAccount = ChartOfAccount::where('code', '2-2002')->firstOrFail(); // Hutang Jasmed Perawat
            $operationalRevenueAccount = ChartOfAccount::where('code', '4-1002')->firstOrFail(); // Pendapatan Operasional

            $lines = [];

            // Debit: Cash/AR account
            $lines[] = [
                'account_id' => $cashAccount->id,
                'description' => "Penerimaan {$revenue->reference_number}",
                'debit' => $revenue->total_amount,
                'credit' => 0,
            ];

            // Credit: Jasmed Dokter
            if ($revenue->jasmed_doctor > 0) {
                $lines[] = [
                    'account_id' => $jasmedDoctorAccount->id,
                    'description' => "Jasmed Dokter - {$revenue->reference_number}",
                    'debit' => 0,
                    'credit' => $revenue->jasmed_doctor,
                ];
            }

            // Credit: Jasmed Perawat
            if ($revenue->jasmed_nurse > 0) {
                $lines[] = [
                    'account_id' => $jasmedNurseAccount->id,
                    'description' => "Jasmed Perawat - {$revenue->reference_number}",
                    'debit' => 0,
                    'credit' => $revenue->jasmed_nurse,
                ];
            }

            // Credit: Operational Revenue
            $lines[] = [
                'account_id' => $operationalRevenueAccount->id,
                'description' => "Pendapatan Operasional - {$revenue->reference_number}",
                'debit' => 0,
                'credit' => $revenue->operational_revenue,
            ];

            $entry = $this->accounting->createJournalEntry(
                $lines,
                "Pendapatan {$revenue->unit_label} - {$revenue->reference_number}",
                'Revenue',
                $revenue,
                $revenue->transaction_date
            );
            $this->accounting->postEntry($entry);

            $revenue->update(['status' => 'posted', 'journal_entry_id' => $entry->id]);
        });
    }

    private function getAccountByCode(string $paymentMethod): ChartOfAccount
    {
        $mapping = [
            'cash' => '1-1001',     // Kas Klinik
            'transfer' => '1-1002', // Bank
            'qris' => '1-1002',     // Bank (settlement QRIS)
            'bpjs' => '1-1003',     // Piutang BPJS
            'insurance' => '1-1004', // Piutang Asuransi
        ];
        return ChartOfAccount::where('code', $mapping[$paymentMethod])->firstOrFail();
    }
}
