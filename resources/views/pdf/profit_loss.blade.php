<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Laba Rugi - {{ $report['period']['type'] === 'yearly' ? 'Tahun ' . $report['period']['year'] : 'Bulan ' . $months[$report['period']['month']] . ' ' . $report['period']['year'] }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #1e293b; padding: 25px; }

        .header { text-align: center; border-b: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px; }
        .header h1 { font-size: 16px; font-weight: bold; color: #0f172a; }
        .header h2 { font-size: 13px; font-weight: bold; color: #059669; margin-top: 2px; }
        .header p { font-size: 9px; color: #64748b; margin-top: 2px; }

        .report-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .report-table th { background: #0f172a; color: white; padding: 7px 12px; text-align: left; font-size: 10px; font-weight: bold; }
        .report-table td { padding: 6px 12px; border-bottom: 1px solid #e2e8f0; }
        .report-table td.amount { text-align: right; font-weight: 500; }

        .section-header td { background: #f1f5f9; font-weight: bold; color: #334155; }
        .subtotal td { background: #f8fafc; font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1; }

        .net-box { background: #0f172a; color: white; padding: 10px 14px; margin-top: 15px; border-radius: 4px; display: flex; justify-content: space-between; align-items: center; font-size: 12px; font-weight: bold; }
        .net-box.profit { background: #047857; }
        .net-box.loss { background: #c2410c; }

        .footer { margin-top: 25px; text-align: right; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="header">
        <h1>KLINIK PRATAMA RAWAT INAP WARNO HUSADA</h1>
        <h2>LAPORAN LABA RUGI (PROFIT & LOSS)</h2>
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
                <th>AKUN / RINCEN KEUANGAN</th>
                <th style="text-align: right;">JUMLAH (RP)</th>
            </tr>
        </thead>
        <tbody>
            <!-- REVENUE -->
            <tr class="section-header">
                <td colspan="2" style="background:#dcfce7;color:#15803d;">PENDAPATAN OPERASIONAL</td>
            </tr>
            @forelse($report['revenues'] as $acc)
                <tr>
                    <td style="padding-left: 20px;">
                        <span style="color:#64748b;font-family:monospace;">{{ $acc['code'] }}</span> {{ $acc['name'] }}
                    </td>
                    <td class="amount" style="color:#15803d;">{{ fmt($acc['balance']) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="padding-left:20px;color:#94a3b8;">Tidak ada catatan pendapatan pada periode ini.</td></tr>
            @endforelse
            <tr class="subtotal">
                <td style="color:#15803d;">TOTAL PENDAPATAN</td>
                <td class="amount" style="color:#15803d;font-size:11px;">{{ fmt($report['total_revenue']) }}</td>
            </tr>

            <!-- EXPENSES -->
            <tr class="section-header">
                <td colspan="2" style="background:#ffe4e6;color:#be123c;">BIAYA OPERASIONAL & BEBAN</td>
            </tr>
            @forelse($report['expenses'] as $acc)
                <tr>
                    <td style="padding-left: 20px;">
                        <span style="color:#64748b;font-family:monospace;">{{ $acc['code'] }}</span> {{ $acc['name'] }}
                    </td>
                    <td class="amount" style="color:#be123c;">{{ fmt($acc['balance']) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="padding-left:20px;color:#94a3b8;">Tidak ada catatan biaya pada periode ini.</td></tr>
            @endforelse
            <tr class="subtotal">
                <td style="color:#be123c;">TOTAL BIAYA OPERASIONAL</td>
                <td class="amount" style="color:#be123c;font-size:11px;">{{ fmt($report['total_expense']) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="net-box {{ $report['net_income'] >= 0 ? 'profit' : 'loss' }}">
        <div style="float: left;">
            {{ $report['net_income'] >= 0 ? 'LABA BERSIH PERIODE BERJALAN' : 'RUGI BERSIH PERIODE BERJALAN' }}
        </div>
        <div style="float: right;">
            {{ fmt($report['net_income']) }}
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="footer">
        Dicetak dari SimKlinik Warno Husada pada {{ now()->setTimezone('Asia/Jakarta')->format('d F Y H:i') }} WIB
    </div>
</body>
</html>
