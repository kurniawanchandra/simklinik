<?php
namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Revenue;
use App\Models\Expense;
use App\Models\PettyCashRequest;
use App\Models\WorkShift;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Models\ServiceUnit;
use App\Services\RevenueService;
use App\Services\ExpenseService;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Memulai re-seeding data dummy dari tanggal 9 April 2026...');

        $accountingService = app(\App\Services\AccountingService::class);
        $revenueService = app(RevenueService::class);
        $expenseService = app(ExpenseService::class);
        $payrollService = app(PayrollService::class);

        // 0. Initial Owner Capital (Modal Awal Pemilik) per 9 April 2026
        $this->command->info('0. Posting Modal Awal Pemilik Klinik (Rp 500.000.000) per 9 April 2026...');
        $bankAcc = \App\Models\ChartOfAccount::where('code', '1-1002')->firstOrFail();
        $capitalAcc = \App\Models\ChartOfAccount::where('code', '3-1001')->firstOrFail();

        $capitalEntry = $accountingService->createJournalEntry(
            [
                ['account_id' => $bankAcc->id, 'description' => 'Setoran Modal Awal Pemilik Klinik', 'debit' => 500000000, 'credit' => 0],
                ['account_id' => $capitalAcc->id, 'description' => 'Setoran Modal Awal Pemilik Klinik', 'debit' => 0, 'credit' => 500000000],
            ],
            'Setoran Modal Awal Klinik Warno Husada',
            'Capital',
            null,
            Carbon::create(2026, 4, 9)
        );
        $accountingService->postEntry($capitalEntry);

        // 1. Create Employees
        $this->command->info('1. Membuat data Karyawan & Dokter...');
        $employeesData = [
            [
                'employee_number' => 'EMP-001',
                'name' => 'Dr. Hendra Wijaya, Sp.PD',
                'nik' => '3374011508850001',
                'phone' => '081234567801',
                'address' => 'Jl. Pandanaran No. 12, Semarang',
                'position' => 'doctor',
                'department' => 'Poliklinik Penyakit Dalam',
                'join_date' => '2024-01-10',
                'employment_type' => 'permanent',
                'basic_salary' => 6500000,
                'position_allowance' => 2000000,
            ],
            [
                'employee_number' => 'EMP-002',
                'name' => 'Dr. Anisa Rahmawati, Sp.A',
                'nik' => '3374012204900002',
                'phone' => '081234567802',
                'address' => 'Jl. Gajah Mada No. 45, Semarang',
                'position' => 'doctor',
                'department' => 'Poliklinik Anak',
                'join_date' => '2024-03-15',
                'employment_type' => 'permanent',
                'basic_salary' => 6000000,
                'position_allowance' => 1800000,
            ],
            [
                'employee_number' => 'EMP-003',
                'name' => 'Dr. Cynthia Lestari',
                'nik' => '3374011809920003',
                'phone' => '081234567803',
                'address' => 'Jl. Pemuda No. 88, Semarang',
                'position' => 'doctor',
                'department' => 'Rawat Jalan & IGD',
                'join_date' => '2024-06-01',
                'employment_type' => 'permanent',
                'basic_salary' => 4500000,
                'position_allowance' => 1200000,
            ],
            [
                'employee_number' => 'EMP-004',
                'name' => 'Suster Ratna Juwita, S.Kep',
                'nik' => '3374010511940004',
                'phone' => '081234567804',
                'address' => 'Jl. Majapahit No. 102, Semarang',
                'position' => 'nurse',
                'department' => 'Keperawatan Rawat Jalan',
                'join_date' => '2023-08-01',
                'employment_type' => 'permanent',
                'basic_salary' => 3200000,
                'position_allowance' => 600000,
            ],
            [
                'employee_number' => 'EMP-005',
                'name' => 'Suster Dewi Anggraini',
                'nik' => '3374011210960005',
                'phone' => '081234567805',
                'address' => 'Jl. Mataram No. 67, Semarang',
                'position' => 'nurse',
                'department' => 'Keperawatan Rawat Inap',
                'join_date' => '2024-02-01',
                'employment_type' => 'permanent',
                'basic_salary' => 3000000,
                'position_allowance' => 500000,
            ],
            [
                'employee_number' => 'EMP-006',
                'name' => 'Bidan Sri Wahyuni, A.Md.Keb',
                'nik' => '3374012003950006',
                'phone' => '081234567806',
                'address' => 'Jl. Supriyadi No. 23, Semarang',
                'position' => 'midwife',
                'department' => 'Poli KIA / Kebidanan',
                'join_date' => '2024-04-10',
                'employment_type' => 'permanent',
                'basic_salary' => 3100000,
                'position_allowance' => 500000,
            ],
            [
                'employee_number' => 'EMP-007',
                'name' => 'Apt. Fahmi Reza, S.Farm',
                'nik' => '3374011407910007',
                'phone' => '081234567807',
                'address' => 'Jl. Ahmad Yani No. 15, Semarang',
                'position' => 'pharmacist',
                'department' => 'Instalasi Farmasi',
                'join_date' => '2023-11-01',
                'employment_type' => 'permanent',
                'basic_salary' => 3800000,
                'position_allowance' => 800000,
            ],
            [
                'employee_number' => 'EMP-008',
                'name' => 'Maya Kartika',
                'nik' => '3374012802980008',
                'phone' => '081234567808',
                'address' => 'Jl. MT Haryono No. 50, Semarang',
                'position' => 'admin',
                'department' => 'Kasir & Pendaftaran',
                'join_date' => '2024-05-01',
                'employment_type' => 'permanent',
                'basic_salary' => 2800000,
                'position_allowance' => 400000,
            ],
            [
                'employee_number' => 'EMP-009',
                'name' => 'Budi Santoso',
                'nik' => '3374011006930009',
                'phone' => '081234567809',
                'address' => 'Jl. Veteran No. 34, Semarang',
                'position' => 'admin',
                'department' => 'Keuangan & Akuntansi',
                'join_date' => '2023-09-01',
                'employment_type' => 'permanent',
                'basic_salary' => 3000000,
                'position_allowance' => 500000,
            ],
            [
                'employee_number' => 'EMP-010',
                'name' => 'Slamet Riyadi',
                'nik' => '3374010101880010',
                'phone' => '081234567810',
                'address' => 'Jl. Siliwangi No. 90, Semarang',
                'position' => 'general',
                'department' => 'Umum & Maintenance',
                'join_date' => '2024-01-01',
                'employment_type' => 'permanent',
                'basic_salary' => 2500000,
                'position_allowance' => 300000,
            ],
        ];

        $employees = [];
        foreach ($employeesData as $emp) {
            $employees[] = Employee::firstOrCreate(['employee_number' => $emp['employee_number']], $emp);
        }

        // Fetch Service Units
        $units = ServiceUnit::with('polyclinics')->get();
        $rjUnit = $units->where('code', 'outpatient')->first();
        $riUnit = $units->where('code', 'inpatient')->first();
        $farUnit = $units->where('code', 'pharmacy')->first();

        // 2. Generate Transactions Starting From April 9, 2026 to August 12, 2026
        $this->command->info('2. Generating Pendapatan & Pengeluaran (Mulai 9 April 2026 - Agustus 2026)...');

        $months = [
            ['year' => 2026, 'month' => 4, 'name' => 'April 2026 (Mulai 9 April)', 'start_day' => 9, 'end_day' => 30],
            ['year' => 2026, 'month' => 5, 'name' => 'Mei 2026', 'start_day' => 1, 'end_day' => 31],
            ['year' => 2026, 'month' => 6, 'name' => 'Juni 2026', 'start_day' => 1, 'end_day' => 30],
            ['year' => 2026, 'month' => 7, 'name' => 'Juli 2026', 'start_day' => 1, 'end_day' => 31],
            ['year' => 2026, 'month' => 8, 'name' => 'Agustus 2026', 'start_day' => 1, 'end_day' => 12],
        ];

        $patients = [
            'Bpk. Bambang Utomo', 'Ibu Nurhayati', 'An. Kevin Sanjaya', 'Ny. Siti Aminah',
            'Bpk. Joko Susilo', 'Sdr. Rizky Febrian', 'Ibu Melati Putri', 'Bpk. Agus Raharjo',
            'An. Kirana Dewi', 'Ny. Dewi Sartika', 'Bpk. Herman Kertajaya', 'Ibu Endang Sri',
            'Sdr. Bayu Pratama', 'An. Clarissa Putri', 'Ny. Tri Wahyuni', 'Bpk. Eko Prasetyo'
        ];

        $paymentMethods = ['cash', 'cash', 'transfer', 'qris', 'bpjs', 'insurance'];

        foreach ($months as $m) {
            $year = $m['year'];
            $month = $m['month'];
            $startDay = $m['start_day'];
            $endDay = $m['end_day'];

            // High Volume Profitable Revenues (50-65 transactions per month)
            $numRevenues = rand(50, 65);
            for ($i = 1; $i <= $numRevenues; $i++) {
                $day = rand($startDay, $endDay);
                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $patient = $patients[array_rand($patients)];
                $rmNumber = 'RM-' . rand(10000, 99999);
                $method = $paymentMethods[array_rand($paymentMethods)];

                // Pick random unit type
                $type = rand(1, 10);
                if ($type <= 5) { // Rawat Jalan
                    $poly = $rjUnit?->polyclinics?->random();
                    $amount = rand(40, 110) * 10000; // Rp 400.000 - Rp 1.100.000
                    $rev = $revenueService->createRevenue([
                        'transaction_date' => $dateStr,
                        'unit' => 'outpatient',
                        'service_unit_id' => $rjUnit?->id,
                        'poly_name' => $poly?->name ?? 'Poli Penyakit Dalam',
                        'polyclinic_id' => $poly?->id,
                        'payment_method' => $method,
                        'patient_name' => $patient,
                        'patient_number' => $rmNumber,
                        'service_description' => 'Pemeriksaan & Konsultasi Dokter Spesialis ' . ($poly?->name ?? 'Poli Utama') . ' + Obat & Lab',
                        'total_amount' => $amount,
                    ]);
                } elseif ($type <= 8) { // Rawat Inap (High profit)
                    $poly = $riUnit?->polyclinics?->random();
                    $amount = rand(400, 950) * 10000; // Rp 4.000.000 - Rp 9.500.000
                    $rev = $revenueService->createRevenue([
                        'transaction_date' => $dateStr,
                        'unit' => 'inpatient',
                        'service_unit_id' => $riUnit?->id,
                        'poly_name' => $poly?->name ?? 'Kamar VIP Utama',
                        'polyclinic_id' => $poly?->id,
                        'payment_method' => $method,
                        'patient_name' => $patient,
                        'patient_number' => $rmNumber,
                        'service_description' => 'Paket Perawatan Rawat Inap VIP ' . ($poly?->name ?? 'Kamar VIP') . ' + Visite Dokter',
                        'total_amount' => $amount,
                    ]);
                } else { // Farmasi / Apotek
                    $amount = rand(30, 85) * 10000; // Rp 300.000 - Rp 850.000
                    $rev = $revenueService->createRevenue([
                        'transaction_date' => $dateStr,
                        'unit' => 'pharmacy',
                        'service_unit_id' => $farUnit?->id,
                        'payment_method' => $method,
                        'patient_name' => $patient,
                        'patient_number' => $rmNumber,
                        'service_description' => 'Pembelian Obat Resep Spesialis & Suplemen',
                        'total_amount' => $amount,
                    ]);
                }

                // Post all revenues automatically
                $revenueService->postRevenue($rev);
            }

            // Controlled Expenses (Well below revenues for healthy net profit)
            // 1. Medicine & BMHP Purchase
            $exp1Date = rand(max($startDay, 10), min($endDay, 15));
            $exp1 = $expenseService->createExpense([
                'transaction_date' => sprintf('%04d-%02d-%02d', $year, $month, $exp1Date),
                'expense_category' => 'medicine',
                'vendor_name' => 'PT Kimia Farma Trading & Distribution',
                'description' => "Pembelian Stok Obat-obatan & BMHP Resep Periode {$m['name']}",
                'amount' => rand(350, 600) * 10000, // Rp 3.500.000 - Rp 6.000.000
                'payment_method' => 'transfer',
            ]);
            $expenseService->postExpense($exp1);

            // 2. Listrik PLN
            $exp2Date = rand(max($startDay, 12), min($endDay, 18));
            $exp2 = $expenseService->createExpense([
                'transaction_date' => sprintf('%04d-%02d-%02d', $year, $month, $exp2Date),
                'expense_category' => 'operational',
                'vendor_name' => 'PT PLN (Persero)',
                'description' => "Tagihan Listrik PLN Klinik Periode {$m['name']}",
                'amount' => rand(250, 350) * 10000, // Rp 2.500.000 - Rp 3.500.000
                'payment_method' => 'transfer',
            ]);
            $expenseService->postExpense($exp2);

            // 3. Air PDAM & Internet
            $exp3Date = rand(max($startDay, 15), min($endDay, 20));
            $exp3 = $expenseService->createExpense([
                'transaction_date' => sprintf('%04d-%02d-%02d', $year, $month, $exp3Date),
                'expense_category' => 'operational',
                'vendor_name' => 'Telkom Indihome Dedicated',
                'description' => "Langganan Internet Dedicated & Telepon Klinik {$m['name']}",
                'amount' => 1250000,
                'payment_method' => 'transfer',
            ]);
            $expenseService->postExpense($exp3);

            // 4. Pemeliharaan Alkes & AC
            $exp4Date = rand(max($startDay, 18), min($endDay, 25));
            $exp4 = $expenseService->createExpense([
                'transaction_date' => sprintf('%04d-%02d-%02d', $year, $month, $exp4Date),
                'expense_category' => 'maintenance',
                'vendor_name' => 'CV Medika Service Jaya',
                'description' => "Servis AC Rutin & Kalibrasi Peralatan Medis Poli {$m['name']}",
                'amount' => rand(120, 220) * 10000,
                'payment_method' => 'cash',
            ]);
            $expenseService->postExpense($exp4);

            // 3. Generate Payroll for the month
            $this->command->info("   Generating & Finalizing Payroll {$m['name']}...");
            $period = $payrollService->createOrGetPeriod($month, $year);
            $payrollService->generatePayroll($period);
            $payrollService->finalizePayroll($period);

            // 4. Create Petty Cash Requests
            $adminUser = User::first() ?? User::create([
                'name' => 'Administrator SIMKLINIK',
                'email' => 'admin@simklinik.com',
                'password' => Hash::make('password'),
            ]);

            $pcrDate = rand(max($startDay, 10), min($endDay, 26));
            PettyCashRequest::create([
                'request_date' => sprintf('%04d-%02d-%02d', $year, $month, $pcrDate),
                'reference_number' => 'PCR-' . $year . '-' . sprintf('%02d', $month) . '-' . rand(100, 999),
                'requested_by' => $adminUser->id,
                'purpose' => 'Pembelian ATK, Kwitansi, & Konsumsi Rapat Koordinasi',
                'category' => 'operational',
                'amount' => rand(25, 60) * 10000,
                'status' => 'disbursed',
                'reviewed_by' => $adminUser->id,
                'reviewed_at' => sprintf('%04d-%02d-%02d 10:00:00', $year, $month, $pcrDate),
                'disbursed_by' => $adminUser->id,
                'disbursed_at' => sprintf('%04d-%02d-%02d 11:30:00', $year, $month, $pcrDate),
            ]);
        }

        $this->command->info('✓ Seeding data dummy dari tanggal 9 April 2026 selesai dengan sukses!');
    }
}
