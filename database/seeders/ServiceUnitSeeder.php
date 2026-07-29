<?php
namespace Database\Seeders;

use App\Models\Polyclinic;
use App\Models\ServiceUnit;
use Illuminate\Database\Seeder;

class ServiceUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [
                'code' => 'outpatient',
                'name' => 'Rawat Jalan',
                'jasmed_doctor_pct' => 0.00,
                'jasmed_nurse_pct' => 0.00,
                'operational_pct' => 100.00,
                'polyclinics' => [
                    'Poli Umum',
                    'Poli Gigi & Mulut',
                    'Poli KIA / Kebidanan',
                    'Poli Anak',
                    'Poli Penyakit Dalam',
                    'Poli Bedah Minor / Tindakan',
                    'UGD 24 Jam',
                ]
            ],
            [
                'code' => 'inpatient',
                'name' => 'Rawat Inap',
                'jasmed_doctor_pct' => 0.00,
                'jasmed_nurse_pct' => 0.00,
                'operational_pct' => 100.00,
                'polyclinics' => [
                    'Ruang Perawatan Utama',
                    'Ruang Perawatan VIP',
                    'Kamar Bersalin (VK)',
                ]
            ],
            [
                'code' => 'pharmacy',
                'name' => 'Farmasi / Apotek',
                'jasmed_doctor_pct' => 0.00,
                'jasmed_nurse_pct' => 0.00,
                'operational_pct' => 100.00,
                'polyclinics' => []
            ],
            [
                'code' => 'laboratory',
                'name' => 'Laboratorium',
                'jasmed_doctor_pct' => 0.00,
                'jasmed_nurse_pct' => 0.00,
                'operational_pct' => 100.00,
                'polyclinics' => [
                    'Patologi Klinik',
                    'Darah Lengkap & Kimia Darah',
                ]
            ]
        ];

        foreach ($units as $uData) {
            $polyList = $uData['polyclinics'];
            unset($uData['polyclinics']);

            $unit = ServiceUnit::firstOrCreate(['code' => $uData['code']], $uData);

            foreach ($polyList as $polyName) {
                Polyclinic::firstOrCreate([
                    'service_unit_id' => $unit->id,
                    'name' => $polyName,
                ]);
            }
        }
    }
}
