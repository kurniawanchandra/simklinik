<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perhitungan Hasil Usaha (PHU) - {{ $report['period']['type'] === 'yearly' ? 'Tahun ' . $report['period']['year'] : 'Bulan ' . $months[$report['period']['month']] . ' ' . $report['period']['year'] }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #1e293b; padding: 25px; }

        .header { text-align: center; border-b: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px; }
        .header h1 { font-size: 16px; font-weight: bold; color: #0f172a; }
        .header h2 { font-size: 13px; font-weight: bold; color: #0d9488; margin-top: 2px; }
        .header p { font-size: 9px; color: #64748b; margin-top: 2px; }

        .report-table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 15px; }
        .report-table th { background: #0f172a; color: white; padding: 7px 12px; text-align: left; font-size: 10px; font-weight: bold; }
        .report-table td { padding: 6px 12px; border-bottom: 1px solid #e2e8f0; }
        .report-table td.amount { text-align: right; font-weight: 500; }

        .section-header td { background: #f1f5f9; font-weight: bold; color: #334155; }
        .subtotal td { background: #f8fafc; font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1; }

        .net-box { background: #0d9488; color: white; padding: 10px 14px; margin-top: 10px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .net-box.loss { background: #c2410c; }

        .alloc-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .alloc-table th { background: #334155; color: white; padding: 6px 10px; text-align: left; font-size: 9px; }
        .alloc-table td { padding: 5px 10px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }

        .footer { margin-top: 25px; text-align: right; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="header">
        <h1>KLINIK PRATAMA RAWAT INAP WARNO HUSADA</h1>
        <h2>LAPORAN PERHITUNGAN HASIL USAHA (PHU)</h2>
        <p>
            Periode:
            @if($report['period']['type'] === 'yearly')
                Tahun {{ $report['period']['year'] }} (1 Januari &mdash; 31 Desember {{ $report['period']['year'] }})
            @else
                {{ $months[$report['period']['month']] }} {{ $report['period']['year'] }}
            @endif
        </p>
    </div>

    @php
        if (!function_exists('fmt')) {
            function fmt($val) {
                if ($val === null) return 'Rp 0';
                $num = (float) $val;
                $formatted = 'Rp ' . number_format(abs($num), 0, ',', '.');
                return $num < 0 ? '(' . $formatted . ')' : $formatted;
            }
        }
    @endphp

    <table class="report-table">
        <thead>
            <tr>
                <th>URAIAN KOMPONEN HASIL USAHA</th>
                <th style="text-align: right;">JUMLAH (RP)</th>
            </tr>
        </thead>
        <tbody>
            <!-- GROSS REVENUE -->
            <tr class="section-header">
                <td colspan="2" style="background:#ccfbf1;color:#0f766e;">1. PENDAPATAN BRUTO OPERASIONAL</td>
            </tr>
            @forelse($report['revenue_by_unit'] as $unit)
                <tr>
                    <td style="padding-left: 20px;">Pendapatan Unit {{ $unit['label'] }}</td>
                    <td class="amount">{{ fmt($unit['gross']) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="padding-left: 20px;color:#94a3b8;">Belum ada data pendapatan</td></tr>
            @endforelse
            <tr class="subtotal">
                <td style="color:#0f766e;">TOTAL PENDAPATAN BRUTO (A)</td>
                <td class="amount" style="color:#0f766e;">{{ fmt($report['gross_revenue']) }}</td>
            </tr>

            <!-- MEDICAL FEES DEDUCTION -->
            <tr class="section-header">
                <td colspan="2" style="background:#fef3c7;color:#b45309;">2. BEBAN JASA MEDIS (JASMED) DOKTER & PERAWAT</td>
            </tr>
            <tr>
                <td style="padding-left: 20px;">Jasa Medis Dokter</td>
                <td class="amount" style="color:#b45309;">{{ fmt($report['jasmed_doctor']) }}</td>
            </tr>
            <tr>
                <td style="padding-left: 20px;">Jasa Medis Perawat</td>
                <td class="amount" style="color:#b45309;">{{ fmt($report['jasmed_nurse']) }}</td>
            </tr>
            <tr class="subtotal">
                <td style="color:#b45309;">TOTAL POTONGAN JASA MEDIS (B)</td>
                <td class="amount" style="color:#b45309;">{{ fmt($report['total_jasmed']) }}</td>
            </tr>

            <!-- NET REVENUE -->
            <tr class="subtotal" style="background:#e0f2fe;">
                <td style="color:#0369a1;font-size:11px;">PENDAPATAN NETTO OPERASIONAL KLINIK (C = A - B)</td>
                <td class="amount" style="color:#0369a1;font-size:11px;">{{ fmt($report['net_operational_revenue']) }}</td>
            </tr>

            <!-- EXPENSES -->
            <tr class="section-header">
                <td colspan="2" style="background:#ffe4e6;color:#be123c;">3. BEBAN BIAYA OPERASIONAL & BEBAN USAHA</td>
            </tr>
            @forelse($report['expenses'] as $acc)
                <tr>
                    <td style="padding-left: 20px;">
                        <span style="color:#64748b;font-family:monospace;">{{ $acc['code'] }}</span> {{ $acc['name'] }}
                    </td>
                    <td class="amount" style="color:#be123c;">{{ fmt($acc['balance']) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="padding-left:20px;color:#94a3b8;">Tidak ada data beban operasional</td></tr>
            @endforelse
            <tr class="subtotal">
                <td style="color:#be123c;">TOTAL BIAYA OPERASIONAL (D)</td>
                <td class="amount" style="color:#be123c;">{{ fmt($report['total_expense']) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- SHU -->
    <div class="net-box {{ $report['shu'] >= 0 ? '' : 'loss' }}">
        <div style="float: left;">
            SISA HASIL USAHA (SHU / LABA BERSIH OPERASIONAL) (C - D)
        </div>
        <div style="float: right;">
            {{ fmt($report['shu']) }}
        </div>
        <div style="clear: both;"></div>
    </div>

    <!-- ALLOCATION SECTION -->
    <div style="margin-top: 20px;">
        <h3 style="font-size: 11px; font-weight: bold; color: #0f172a; margin-bottom: 5px;">4. RENCANA ALOKASI DISTRIBUSI HASIL USAHA (SHU)</h3>
        <table class="alloc-table">
            <thead>
                <tr>
                    <th>KOMPONEN ALOKASI SHU</th>
                    <th style="text-align: center; width: 15%;">PORSI (%)</th>
                    <th style="text-align: right; width: 30%;">NILAI ALOKASI (RP)</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $shuBase = max(0, $report['shu']);
                    $allocs = [
                        ['label' => 'Dana Cadangan & Pengembangan Klinik', 'pct' => $allocations['dev'] ?? 40],
                        ['label' => 'Jasa Pemilik / Yayasan', 'pct' => $allocations['owner'] ?? 30],
                        ['label' => 'Jasa Pengurus & Manajemen Klinik', 'pct' => $allocations['mgmt'] ?? 15],
                        ['label' => 'Dana Kesejahteraan Karyawan & Nakes', 'pct' => $allocations['emp'] ?? 10],
                        ['label' => 'Dana Sosial, Pendidikan & Edukasi', 'pct' => $allocations['social'] ?? 5],
                    ];
                @endphp
                @foreach($allocs as $al)
                    <tr>
                        <td>{{ $al['label'] }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $al['pct'] }}%</td>
                        <td style="text-align: right; font-weight: 500;">{{ fmt($shuBase * ($al['pct'] / 100)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    <!-- CATATAN & PENJELASAN KOMPONEN BIAYA PHU -->
    <div style="margin-top: 15px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #f8fafc;">
        <h4 style="font-size: 9px; font-weight: bold; color: #0f172a; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 6px;">
            CATATAN & PENJELASAN KOMPONEN BIAYA-BIAYA DALAM LAPORAN PHU
        </h4>
        <table style="width: 100%; border-collapse: collapse; font-size: 8px; color: #334155;">
            <tr>
                <td style="width: 33%; vertical-align: top; padding-right: 6px;">
                    <strong style="color: #b45309;">• BEBAN JASA MEDIS (JASMED):</strong><br>
                    Potongan kompensasi tindakan langsung untuk Dokter Spesialis/Umum dan Bidan/Perawat dari billing layanan.
                </td>
                <td style="width: 33%; vertical-align: top; padding-right: 6px; padding-left: 6px; border-left: 1px solid #e2e8f0;">
                    <strong style="color: #2563eb;">• OBAT, BMHP & ALKES:</strong><br>
                    Biaya stok obat resep/OTC, BMHP medis (spuit, infus, APD, kassa), serta servis/kalibrasi alkes & AC.
                </td>
                <td style="width: 34%; vertical-align: top; padding-left: 6px; border-left: 1px solid #e2e8f0;">
                    <strong style="color: #be123c;">• BIAYA OPERASIONAL & GAJI:</strong><br>
                    Biaya utilitas (PLN, PDAM, Internet), kas kecil (ATK/konsumsi), dan gaji bulanan pegawai non-jasmed.
                </td>
            </tr>
        </table>
        <div style="margin-top: 6px; font-size: 8px; color: #0f766e; background: #ccfbf1; padding: 4px 8px; border-radius: 4px;">
            <strong>Formula SHU:</strong> Pendapatan Bruto ({{ fmt($report['gross_revenue']) }}) &minus; Jasmed ({{ fmt($report['total_jasmed']) }}) &minus; Total Biaya ({{ fmt($report['total_expense']) }}) = <strong>SHU: {{ fmt($report['shu']) }}</strong>.
        </div>
    </div>

    <div class="footer">
        Dicetak dari SimKlinik Warno Husada pada {{ now()->setTimezone('Asia/Jakarta')->format('d F Y H:i') }} WIB
    </div>
</body>
</html>
