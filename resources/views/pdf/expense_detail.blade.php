<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Detail Jurnal Biaya - SimKlinik Warno Husada</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 9px; color: #1e293b; padding: 20px; }

        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { font-size: 15px; font-weight: bold; color: #0f172a; }
        .header h2 { font-size: 12px; font-weight: bold; color: #e11d48; margin-top: 2px; }
        .header p { font-size: 9px; color: #64748b; margin-top: 2px; }

        .summary-box { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary-box td { border: 1px solid #cbd5e1; padding: 6px 10px; background: #f8fafc; font-size: 9px; }
        .summary-box .val { font-weight: bold; color: #e11d48; font-size: 11px; }

        .report-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .report-table th { background: #0f172a; color: white; padding: 6px 8px; text-align: left; font-size: 9px; }
        .report-table td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .report-table td.amount { text-align: right; font-weight: bold; color: #be123c; }
        .report-table tfoot td { font-weight: bold; background: #fff1f2; border-top: 2px solid #fecdd3; color: #9f1239; }

        .footer { margin-top: 15px; text-align: right; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="header">
        <h1>KLINIK PRATAMA RAWAT INAP WARNO HUSADA</h1>
        <h2>LAPORAN DETAIL JURNAL BIAYA (EXPENSE JOURNAL LINES)</h2>
        <p>Dicetak dari Buku Jurnal Akuntansi Klinik</p>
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

    <table class="summary-box">
        <tr>
            <td style="width: 33%;">
                Total Nominal Biaya:<br>
                <span class="val">{{ fmt($data['summary']['total_amount'] ?? 0) }}</span>
            </td>
            <td style="width: 33%;">
                Jumlah Transaksi Jurnal:<br>
                <span class="val" style="color: #0f172a;">{{ $data['summary']['count_entries'] ?? 0 }} Jurnal</span>
            </td>
            <td style="width: 34%;">
                Jumlah Akun Biaya Terpakai:<br>
                <span class="val" style="color: #6b21a8;">{{ count($data['summary']['by_account'] ?? []) }} Akun</span>
            </td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 13%;">No. Jurnal</th>
                <th style="width: 25%;">Akun Biaya (COA)</th>
                <th style="width: 32%;">Keterangan / Detail Transaksi</th>
                <th style="width: 10%;">Sumber</th>
                <th style="width: 10%; text-align: right;">Debit (Biaya)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['lines'] as $line)
                <tr>
                    <td style="white-space: nowrap;">{{ optional($line->journalEntry)->entry_date ? \Carbon\Carbon::parse($line->journalEntry->entry_date)->format('d/m/Y') : '-' }}</td>
                    <td><span style="font-family: monospace;">{{ optional($line->journalEntry)->reference_number }}</span></td>
                    <td><strong style="font-family: monospace;">{{ optional($line->account)->code }}</strong> {{ optional($line->account)->name }}</td>
                    <td>{{ $line->description ?: optional($line->journalEntry)->description }}</td>
                    <td>{{ optional($line->journalEntry)->source_type }}</td>
                    <td class="amount">{{ fmt($line->debit) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #94a3b8; padding: 15px;">Tidak ada transaksi jurnal biaya</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="text-align: right; font-weight: bold;">TOTAL BIAYA:</td>
                <td class="amount">{{ fmt($data['summary']['total_amount'] ?? 0) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Dicetak dari SimKlinik Warno Husada pada {{ now()->setTimezone('Asia/Jakarta')->format('d F Y H:i') }} WIB
    </div>
</body>
</html>
