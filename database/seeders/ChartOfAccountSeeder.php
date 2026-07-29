<?php
namespace Database\Seeders;

use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;

class ChartOfAccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            // ASSETS
            ['code'=>'1-0000','name'=>'ASET','type'=>'asset','normal_balance'=>'debit','sort_order'=>1],
            ['code'=>'1-1000','name'=>'Aset Lancar','type'=>'asset','normal_balance'=>'debit','sort_order'=>2],
            ['code'=>'1-1001','name'=>'Kas Klinik','type'=>'asset','normal_balance'=>'debit','sort_order'=>3],
            ['code'=>'1-1002','name'=>'Bank (Rekening Klinik)','type'=>'asset','normal_balance'=>'debit','sort_order'=>4],
            ['code'=>'1-1003','name'=>'Piutang Klaim BPJS','type'=>'asset','normal_balance'=>'debit','sort_order'=>5],
            ['code'=>'1-1004','name'=>'Piutang Asuransi Swasta','type'=>'asset','normal_balance'=>'debit','sort_order'=>6],
            ['code'=>'1-1005','name'=>'Kas Kecil (Petty Cash)','type'=>'asset','normal_balance'=>'debit','sort_order'=>7],
            ['code'=>'1-1006','name'=>'Persediaan Obat & BMHP','type'=>'asset','normal_balance'=>'debit','sort_order'=>8],
            ['code'=>'1-2000','name'=>'Aset Tetap','type'=>'asset','normal_balance'=>'debit','sort_order'=>9],
            ['code'=>'1-2001','name'=>'Peralatan Medis','type'=>'asset','normal_balance'=>'debit','sort_order'=>10],
            ['code'=>'1-2002','name'=>'Inventaris Kantor','type'=>'asset','normal_balance'=>'debit','sort_order'=>11],
            ['code'=>'1-2901','name'=>'Akumulasi Penyusutan Peralatan','type'=>'asset','normal_balance'=>'credit','sort_order'=>12],

            // LIABILITIES
            ['code'=>'2-0000','name'=>'KEWAJIBAN','type'=>'liability','normal_balance'=>'credit','sort_order'=>20],
            ['code'=>'2-1000','name'=>'Kewajiban Lancar','type'=>'liability','normal_balance'=>'credit','sort_order'=>21],
            ['code'=>'2-1001','name'=>'Hutang Usaha (Supplier Obat)','type'=>'liability','normal_balance'=>'credit','sort_order'=>22],
            ['code'=>'2-1002','name'=>'Hutang Operasional','type'=>'liability','normal_balance'=>'credit','sort_order'=>23],
            ['code'=>'2-2000','name'=>'Hutang Jasa Medis','type'=>'liability','normal_balance'=>'credit','sort_order'=>24],
            ['code'=>'2-2001','name'=>'Hutang Jasmed Dokter','type'=>'liability','normal_balance'=>'credit','sort_order'=>25],
            ['code'=>'2-2002','name'=>'Hutang Jasmed Perawat/Bidan','type'=>'liability','normal_balance'=>'credit','sort_order'=>26],
            ['code'=>'2-3000','name'=>'Hutang Gaji & Tunjangan','type'=>'liability','normal_balance'=>'credit','sort_order'=>27],
            ['code'=>'2-3001','name'=>'Hutang Gaji Karyawan','type'=>'liability','normal_balance'=>'credit','sort_order'=>28],
            ['code'=>'2-4000','name'=>'Hutang BPJS & Pajak','type'=>'liability','normal_balance'=>'credit','sort_order'=>29],
            ['code'=>'2-4001','name'=>'Hutang Iuran BPJS Kesehatan','type'=>'liability','normal_balance'=>'credit','sort_order'=>30],
            ['code'=>'2-4002','name'=>'Hutang Iuran BPJS Ketenagakerjaan','type'=>'liability','normal_balance'=>'credit','sort_order'=>31],

            // EQUITY
            ['code'=>'3-0000','name'=>'EKUITAS','type'=>'equity','normal_balance'=>'credit','sort_order'=>40],
            ['code'=>'3-1001','name'=>'Modal Awal Pemilik','type'=>'equity','normal_balance'=>'credit','sort_order'=>41],
            ['code'=>'3-1002','name'=>'Laba Ditahan','type'=>'equity','normal_balance'=>'credit','sort_order'=>42],
            ['code'=>'3-1003','name'=>'Laba/Rugi Periode Berjalan','type'=>'equity','normal_balance'=>'credit','sort_order'=>43],
            ['code'=>'3-1004','name'=>'Tambahan Modal Pemilik','type'=>'equity','normal_balance'=>'credit','sort_order'=>44],
            ['code'=>'3-2001','name'=>'Prive Pemilik (Pengambilan Pribadi)','type'=>'equity','normal_balance'=>'debit','sort_order'=>45],

            // REVENUE
            ['code'=>'4-0000','name'=>'PENDAPATAN','type'=>'revenue','normal_balance'=>'credit','sort_order'=>50],
            ['code'=>'4-1001','name'=>'Pendapatan Jasa Medis Rawat Jalan','type'=>'revenue','normal_balance'=>'credit','sort_order'=>51],
            ['code'=>'4-1002','name'=>'Pendapatan Operasional Rawat Jalan','type'=>'revenue','normal_balance'=>'credit','sort_order'=>52],
            ['code'=>'4-1003','name'=>'Pendapatan Jasa Medis Rawat Inap','type'=>'revenue','normal_balance'=>'credit','sort_order'=>53],
            ['code'=>'4-1004','name'=>'Pendapatan Operasional Rawat Inap','type'=>'revenue','normal_balance'=>'credit','sort_order'=>54],
            ['code'=>'4-1005','name'=>'Pendapatan Farmasi','type'=>'revenue','normal_balance'=>'credit','sort_order'=>55],
            ['code'=>'4-1006','name'=>'Pendapatan Klaim BPJS','type'=>'revenue','normal_balance'=>'credit','sort_order'=>56],
            ['code'=>'4-1007','name'=>'Pendapatan Klaim Asuransi Swasta','type'=>'revenue','normal_balance'=>'credit','sort_order'=>57],
            ['code'=>'4-9001','name'=>'Pendapatan Lain-lain','type'=>'revenue','normal_balance'=>'credit','sort_order'=>58],
            ['code'=>'4-9002','name'=>'Pendapatan Donasi & Hibah','type'=>'revenue','normal_balance'=>'credit','sort_order'=>59],

            // EXPENSES
            ['code'=>'5-0000','name'=>'BIAYA','type'=>'expense','normal_balance'=>'debit','sort_order'=>60],
            ['code'=>'5-1000','name'=>'Biaya Medis Langsung','type'=>'expense','normal_balance'=>'debit','sort_order'=>61],
            ['code'=>'5-1001','name'=>'Biaya Pembelian Obat','type'=>'expense','normal_balance'=>'debit','sort_order'=>62],
            ['code'=>'5-1002','name'=>'Biaya BMHP','type'=>'expense','normal_balance'=>'debit','sort_order'=>63],
            ['code'=>'5-1003','name'=>'Biaya Jasa Medis Dokter','type'=>'expense','normal_balance'=>'debit','sort_order'=>64],
            ['code'=>'5-1004','name'=>'Biaya Jasa Medis Perawat/Bidan','type'=>'expense','normal_balance'=>'debit','sort_order'=>65],
            ['code'=>'5-2000','name'=>'Biaya Operasional','type'=>'expense','normal_balance'=>'debit','sort_order'=>66],
            ['code'=>'5-2001','name'=>'Biaya Listrik & Air','type'=>'expense','normal_balance'=>'debit','sort_order'=>67],
            ['code'=>'5-2002','name'=>'Biaya Pemeliharaan & Maintenance','type'=>'expense','normal_balance'=>'debit','sort_order'=>68],
            ['code'=>'5-2003','name'=>'Biaya Kebersihan & Sanitasi','type'=>'expense','normal_balance'=>'debit','sort_order'=>69],
            ['code'=>'5-2004','name'=>'Biaya Alat Tulis Kantor','type'=>'expense','normal_balance'=>'debit','sort_order'=>70],
            ['code'=>'5-2005','name'=>'Biaya Komunikasi & Internet','type'=>'expense','normal_balance'=>'debit','sort_order'=>71],
            ['code'=>'5-2006','name'=>'Biaya Bahan Bakar Minyak (BBM) & Transportasi','type'=>'expense','normal_balance'=>'debit','sort_order'=>72],
            ['code'=>'5-3000','name'=>'Biaya SDM','type'=>'expense','normal_balance'=>'debit','sort_order'=>72],
            ['code'=>'5-3001','name'=>'Biaya Gaji & Tunjangan','type'=>'expense','normal_balance'=>'debit','sort_order'=>73],
            ['code'=>'5-3002','name'=>'Biaya Iuran BPJS Kes (Employer)','type'=>'expense','normal_balance'=>'debit','sort_order'=>74],
            ['code'=>'5-3003','name'=>'Biaya Iuran BPJS TK (Employer)','type'=>'expense','normal_balance'=>'debit','sort_order'=>75],
            ['code'=>'5-4001','name'=>'Biaya Penyusutan Aset','type'=>'expense','normal_balance'=>'debit','sort_order'=>76],
            ['code'=>'5-9001','name'=>'Biaya Lain-lain','type'=>'expense','normal_balance'=>'debit','sort_order'=>77],
        ];

        foreach ($accounts as $account) {
            ChartOfAccount::updateOrCreate(['code' => $account['code']], $account);
        }
    }
}
