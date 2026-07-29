<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji - {{ $item->employee->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11px; color: #1e293b; background: #fff; }
        .container { padding: 20px; max-width: 600px; margin: 0 auto; }

        /* Header */
        .header { background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%); color: white; padding: 16px 20px; border-radius: 8px 8px 0 0; }
        .header h1 { font-size: 16px; font-weight: bold; }
        .header p { font-size: 10px; opacity: 0.75; margin-top: 2px; }
        .header-row { display: flex; justify-content: space-between; align-items: center; }
        .slip-badge { background: #10b981; color: white; padding: 4px 12px; border-radius: 20px; font-size: 10px; font-weight: bold; }

        /* Employee Info */
        .emp-info { background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 16px; margin-top: 0; }
        .emp-info table { width: 100%; border-collapse: collapse; }
        .emp-info td { padding: 3px 6px; vertical-align: top; }
        .emp-info td:first-child { color: #64748b; width: 40%; font-size: 10px; }
        .emp-info td:last-child { font-weight: 600; }

        /* Salary Table */
        .section { margin-top: 12px; }
        .section-title { background: #1e293b; color: white; padding: 6px 12px; font-weight: bold; font-size: 10px; border-radius: 4px 4px 0 0; }
        .section-title.deduction { background: #be123c; }
        .salary-table { width: 100%; border-collapse: collapse; border: 1px solid #e2e8f0; }
        .salary-table tr td { padding: 6px 12px; border-bottom: 1px solid #f1f5f9; }
        .salary-table tr:last-child td { border-bottom: none; }
        .salary-table td:last-child { text-align: right; font-weight: 500; }
        .salary-table tr.subtotal td { background: #f8fafc; font-weight: bold; }
        .salary-table tr.subtotal td:first-child { color: #334155; }
        .row-earn td:last-child { color: #059669; }
        .row-ded td:last-child { color: #be123c; }

        /* Net Salary */
        .net-box { margin-top: 12px; background: #0f172a; color: white; padding: 14px 16px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; }
        .net-box .label { font-size: 12px; opacity: 0.75; }
        .net-box .amount { font-size: 20px; font-weight: bold; color: #34d399; }

        /* Footer */
        .footer { margin-top: 16px; display: flex; justify-content: space-between; }
        .sign-box { text-align: center; border-top: 1px solid #cbd5e1; padding-top: 8px; min-width: 130px; }
        .sign-box p { font-size: 9px; color: #64748b; }
        .sign-box .sign-space { height: 40px; }

        /* Divider */
        .divider { border: none; border-top: 2px dashed #e2e8f0; margin: 12px 0; }
    </style>
</head>
<body>
<div class="container">
    <!-- Header -->
    <div class="header">
        <div class="header-row">
            <div>
                <h1>KLINIK PRATAMA RAWAT INAP WARNO HUSADA</h1>
                <p>Sistem Informasi Manajemen Internal &mdash; SimKlinik v1.0</p>
            </div>
            <div>
                <div class="slip-badge">SLIP GAJI</div>
                <p style="text-align:right;margin-top:4px;font-size:10px;opacity:0.7;">{{ $item->payrollPeriod->name }}</p>
            </div>
        </div>
    </div>

    <!-- Employee Info -->
    <div class="emp-info">
        <table>
            <tr>
                <td>No. Karyawan</td>
                <td>{{ $item->employee->employee_number }}</td>
                <td>Tgl Pembayaran</td>
                <td><strong>{{ $item->payrollPeriod->payment_date ? \Carbon\Carbon::parse($item->payrollPeriod->payment_date)->translatedFormat('d F Y') : 'Akhir Bulan' }}</strong></td>
            </tr>
            <tr>
                <td>Nama Karyawan</td>
                <td>{{ $item->employee->name }}</td>
                <td>Periode & Hari Kerja</td>
                <td>{{ $item->payrollPeriod->name }} ({{ $item->working_days }} hari)</td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>{{ Str::title(str_replace('_', ' ', $item->employee->position)) }}</td>
                <td>Hadir</td>
                <td>{{ $item->present_days }} hari</td>
            </tr>
            <tr>
                <td>Departemen</td>
                <td>{{ $item->employee->department ?: '-' }}</td>
                <td>Shift Malam</td>
                <td>{{ $item->night_shifts }}x</td>
            </tr>
            @if($item->employee->bank_name)
            <tr>
                <td>Bank</td>
                <td colspan="3">{{ $item->employee->bank_name }} &mdash; {{ $item->employee->bank_account_number }} a.n. {{ $item->employee->bank_account_name }}</td>
            </tr>
            @endif
        </table>
    </div>

    <!-- Earnings -->
    <div class="section">
        <div class="section-title">PENGHASILAN</div>
        <table class="salary-table">
            <tr class="row-earn">
                <td>Gaji Pokok</td>
                <td>Rp {{ number_format($item->basic_salary, 0, ',', '.') }}</td>
            </tr>
            @if($item->position_allowance > 0)
            <tr class="row-earn">
                <td>Tunjangan Jabatan</td>
                <td>Rp {{ number_format($item->position_allowance, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->shift_allowance > 0)
            <tr class="row-earn">
                <td>Tunjangan Shift Malam ({{ $item->night_shifts }}x)</td>
                <td>Rp {{ number_format($item->shift_allowance, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->medical_incentive > 0)
            <tr class="row-earn">
                <td>Insentif Jasa Medis</td>
                <td>Rp {{ number_format($item->medical_incentive, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->overtime_pay > 0)
            <tr class="row-earn">
                <td>Uang Lembur</td>
                <td>Rp {{ number_format($item->overtime_pay, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->other_allowance > 0)
            <tr class="row-earn">
                <td>Tunjangan Lain-lain</td>
                <td>Rp {{ number_format($item->other_allowance, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr class="subtotal">
                <td>TOTAL PENGHASILAN KOTOR</td>
                <td style="color:#059669">Rp {{ number_format($item->gross_salary, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <!-- Deductions -->
    <div class="section">
        <div class="section-title deduction">POTONGAN</div>
        <table class="salary-table">
            @if($item->bpjs_kes_deduction > 0)
            <tr class="row-ded">
                <td>Iuran BPJS Kesehatan (Karyawan)</td>
                <td>Rp {{ number_format($item->bpjs_kes_deduction, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->bpjs_jht_deduction > 0)
            <tr class="row-ded">
                <td>Iuran BPJS TK - JHT (Karyawan)</td>
                <td>Rp {{ number_format($item->bpjs_jht_deduction, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->bpjs_jp_deduction > 0)
            <tr class="row-ded">
                <td>Iuran BPJS TK - JP (Karyawan)</td>
                <td>Rp {{ number_format($item->bpjs_jp_deduction, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->loan_deduction > 0)
            <tr class="row-ded">
                <td>Cicilan Pinjaman</td>
                <td>Rp {{ number_format($item->loan_deduction, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->late_deduction > 0)
            <tr class="row-ded">
                <td>Potongan Keterlambatan</td>
                <td>Rp {{ number_format($item->late_deduction, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($item->other_deduction > 0)
            <tr class="row-ded">
                <td>Potongan Lain-lain</td>
                <td>Rp {{ number_format($item->other_deduction, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr class="subtotal">
                <td>TOTAL POTONGAN</td>
                <td style="color:#be123c">Rp {{ number_format($item->total_deduction, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <!-- Net Salary -->
    <div class="net-box">
        <div>
            <div class="label">GAJI BERSIH DITERIMA</div>
            <div style="font-size:9px;opacity:0.6;margin-top:2px;">{{ $item->payrollPeriod->name }} &mdash; {{ $item->employee->name }}</div>
        </div>
        <div class="amount">Rp {{ number_format($item->net_salary, 0, ',', '.') }}</div>
    </div>

    <hr class="divider">

    <!-- Signatures -->
    <div class="footer">
        <div class="sign-box">
            <div class="sign-space"></div>
            <p style="font-weight:600;color:#334155;">Dibuat oleh</p>
            <p>HR / Finance</p>
        </div>
        <div class="sign-box">
            <div class="sign-space"></div>
            <p style="font-weight:600;color:#334155;">Mengetahui</p>
            <p>Manager / Pimpinan</p>
        </div>
        <div class="sign-box">
            <div class="sign-space"></div>
            <p style="font-weight:600;color:#334155;">Penerima</p>
            <p>{{ $item->employee->name }}</p>
        </div>
    </div>

    <p style="text-align:center;font-size:9px;color:#94a3b8;margin-top:12px;">
        Dokumen ini digenerate otomatis oleh SimKlinik pada {{ now()->setTimezone('Asia/Jakarta')->format('d F Y H:i') }} WIB.
        Slip gaji ini sah tanpa tanda tangan basah apabila digenerate dari sistem.
    </p>
</div>
</body>
</html>
