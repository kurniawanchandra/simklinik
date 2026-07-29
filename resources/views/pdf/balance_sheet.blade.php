<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Neraca - {{ $report['period']['type'] === 'yearly' ? 'Tahun ' . $report['period']['year'] : 'Bulan ' . $months[$report['period']['month']] . ' ' . $report['period']['year'] }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #1e293b; padding: 25px; }

        .header { text-align: center; border-b: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px; }
        .header h1 { font-size: 16px; font-weight: bold; color: #0f172a; }
        .header h2 { font-size: 13px; font-weight: bold; color: #2563eb; margin-top: 2px; }
        .header p { font-size: 9px; color: #64748b; margin-top: 2px; }

        .grid { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .grid td { vertical-align: top; width: 50%; }

        .report-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .report-table th { background: #1e293b; color: white; padding: 6px 10px; text-align: left; font-size: 10px; }
        .report-table td { padding: 5px 10px; border-bottom: 1px solid #e2e8f0; }
        .report-table td.amount { text-align: right; font-weight: 500; }
        .report-table tfoot td { font-weight: bold; background: #f8fafc; border-top: 2px solid #cbd5e1; }

        .bg-assets th { background: #2563eb; }
        .bg-liabilities th { background: #e11d48; }
        .bg-equity th { background: #059669; }

        .total-box { background: #0f172a; color: white; padding: 8px 12px; font-weight: bold; font-size: 11px; margin-top: 10px; text-align: right; }
        .footer { margin-top: 25px; text-align: right; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="header">
        <h1>KLINIK PRATAMA RAWAT INAP WARNO HUSADA</h1>
        <h2>LAPORAN NERACA KOMPARATIF (BALANCE SHEET)</h2>
        <p>
            Periode: {{ $report['period']['current_label'] }} (Komparasi dengan {{ $report['period']['prev_label'] }})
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

    <table class="grid">
        <tr>
            <!-- LEFT: ASSETS -->
            <td style="padding-right: 8px;">
                <table class="report-table bg-assets">
                    <thead>
                        <tr>
                            <th style="width: 44%;">ASET</th>
                            <th style="width: 28%; text-align: right;">{{ $report['period']['prev_label'] }}</th>
                            <th style="width: 28%; text-align: right;">{{ $report['period']['current_label'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['assets'] as $acc)
                            <tr>
                                <td><span style="color:#64748b;font-family:monospace;font-size:8px;">{{ $acc['code'] }}</span> {{ $acc['name'] }}</td>
                                <td class="amount" style="color:#64748b;">{{ fmt($acc['prev_balance']) }}</td>
                                <td class="amount">{{ fmt($acc['balance']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align:center;color:#94a3b8;">Tidak ada akun aset</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>TOTAL ASET</td>
                            <td class="amount" style="color:#2563eb;">{{ fmt($report['prev_total_assets']) }}</td>
                            <td class="amount" style="color:#1d4ed8;background:#eff6ff;">{{ fmt($report['total_assets']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>

            <!-- RIGHT: LIABILITIES & EQUITY -->
            <td style="padding-left: 8px;">
                <!-- LIABILITIES -->
                <table class="report-table bg-liabilities">
                    <thead>
                        <tr>
                            <th style="width: 44%;">KEWAJIBAN</th>
                            <th style="width: 28%; text-align: right;">{{ $report['period']['prev_label'] }}</th>
                            <th style="width: 28%; text-align: right;">{{ $report['period']['current_label'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['liabilities'] as $acc)
                            <tr>
                                <td><span style="color:#64748b;font-family:monospace;font-size:8px;">{{ $acc['code'] }}</span> {{ $acc['name'] }}</td>
                                <td class="amount" style="color:#64748b;">{{ fmt($acc['prev_balance']) }}</td>
                                <td class="amount">{{ fmt($acc['balance']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align:center;color:#94a3b8;">Tidak ada kewajiban</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>TOTAL KEWAJIBAN</td>
                            <td class="amount" style="color:#e11d48;">{{ fmt($report['prev_total_liabilities']) }}</td>
                            <td class="amount" style="color:#be123c;background:#fff1f2;">{{ fmt($report['total_liabilities']) }}</td>
                        </tr>
                    </tfoot>
                </table>

                <!-- EQUITY -->
                <table class="report-table bg-equity" style="margin-top: 10px;">
                    <thead>
                        <tr>
                            <th style="width: 44%;">EKUITAS</th>
                            <th style="width: 28%; text-align: right;">{{ $report['period']['prev_label'] }}</th>
                            <th style="width: 28%; text-align: right;">{{ $report['period']['current_label'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['equity'] as $acc)
                            <tr>
                                <td><span style="color:#64748b;font-family:monospace;font-size:8px;">{{ $acc['code'] }}</span> {{ $acc['name'] }}</td>
                                <td class="amount" style="color:#64748b;">{{ fmt($acc['prev_balance']) }}</td>
                                <td class="amount">{{ fmt($acc['balance']) }}</td>
                            </tr>
                        @empty
                        @endforelse
                        <tr>
                            <td style="font-weight:600;color:#059669;">Laba/Rugi Periode Berjalan</td>
                            <td class="amount" style="font-weight:600;color:#64748b;">{{ fmt($report['prev_net_income']) }}</td>
                            <td class="amount" style="font-weight:600;color:#059669;background:#ecfdf5;">{{ fmt($report['net_income']) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>TOTAL EKUITAS</td>
                            <td class="amount" style="color:#059669;">{{ fmt($report['prev_total_equity']) }}</td>
                            <td class="amount" style="color:#047857;background:#ecfdf5;">{{ fmt($report['total_equity']) }}</td>
                        </tr>
                    </tfoot>
                </table>

                <div class="total-box">
                    <div>TOTAL PASIVA ({{ $report['period']['prev_label'] }}): {{ fmt($report['prev_total_liabilities'] + $report['prev_total_equity']) }}</div>
                    <div style="font-size:12px;margin-top:2px;">TOTAL PASIVA ({{ $report['period']['current_label'] }}): {{ fmt($report['total_liabilities'] + $report['total_equity']) }}</div>
                </div>
            </td>
        </tr>
    <!-- CATATAN & PENJELASAN LAPORAN NERACA -->
    <div style="margin-top: 15px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #f8fafc;">
        <h4 style="font-size: 9px; font-weight: bold; color: #0f172a; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 6px;">
            CATATAN & PENJELASAN LAPORAN NERACA (BALANCE SHEET)
        </h4>
        <table style="width: 100%; border-collapse: collapse; font-size: 8px; color: #334155;">
            <tr>
                <td style="width: 33%; vertical-align: top; padding-right: 8px;">
                    <strong style="color: #2563eb;">• ASET (AKTIVA):</strong><br>
                    Menyajikan seluruh kekayaan klinik meliputi Kas, Bank, Piutang Pasien, Persediaan Obat/BMHP, serta Peralatan Medis.
                </td>
                <td style="width: 33%; vertical-align: top; padding-right: 8px; padding-left: 8px; border-left: 1px solid #e2e8f0;">
                    <strong style="color: #e11d48;">• KEWAJIBAN (LIABILITAS):</strong><br>
                    Menyajikan utang ke distributor obat/PBF, utang biaya operasional, dan kewajiban jangka pendek/panjang klinik.
                </td>
                <td style="width: 34%; vertical-align: top; padding-left: 8px; border-left: 1px solid #e2e8f0;">
                    <strong style="color: #059669;">• EKUITAS (MODAL BERSIH):</strong><br>
                    Hak milik bersih pemilik klinik setelah dikurangi seluruh kewajiban. Termasuk Modal Awal & Laba/Rugi Berjalan.
                </td>
            </tr>
        </table>
        <div style="margin-top: 6px; font-size: 8px; color: #475569; background: #e2e8f0; padding: 4px 8px; border-radius: 4px;">
            <strong>Persamaan Akuntansi:</strong> Total Aset ({{ fmt($report['total_assets']) }}) = Total Kewajiban + Ekuitas ({{ fmt($report['total_liabilities'] + $report['total_equity']) }}). Status: <strong>{{ abs($report['total_assets'] - ($report['total_liabilities'] + $report['total_equity'])) < 1 ? 'BALANCE (SEIMBANG)' : 'TIDAK BALANCE' }}</strong>.
        </div>
    </div>

    <div class="footer">
        Dicetak dari SimKlinik Warno Husada pada {{ now()->setTimezone('Asia/Jakarta')->format('d F Y H:i') }} WIB
    </div>
</body>
</html>
