<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analytics Kunjungan & Pendapatan Unit/Poli Layanan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 9px; color: #1e293b; padding: 20px; }

        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 12px; }
        .header h1 { font-size: 15px; font-weight: bold; color: #0f172a; }
        .header h2 { font-size: 12px; font-weight: bold; color: #0d9488; margin-top: 2px; }
        .header p { font-size: 9px; color: #64748b; margin-top: 2px; }

        .stats-grid { width: 100%; margin-bottom: 15px; border-collapse: separate; border-spacing: 8px 0; }
        .stat-card { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 12px; text-align: center; }
        .stat-card .title { font-size: 8px; font-weight: bold; color: #64748b; text-transform: uppercase; }
        .stat-card .value { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .stat-card .sub { font-size: 8px; color: #0d9488; margin-top: 1px; }

        .section-title { font-size: 11px; font-weight: bold; color: #0f172a; margin-bottom: 6px; padding-bottom: 3px; border-bottom: 1px solid #e2e8f0; }

        .report-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .report-table th { background: #0f172a; color: white; padding: 6px 8px; text-align: left; font-size: 9px; font-weight: bold; }
        .report-table td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }
        .report-table td.right { text-align: right; }
        .report-table td.bold { font-weight: bold; }

        .two-col { width: 100%; }
        .two-col td { vertical-align: top; width: 50%; padding-right: 6px; }
        .two-col td:last-child { padding-right: 0; padding-left: 6px; }

        .footer { margin-top: 20px; text-align: right; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>KLINIK PRATAMA RAWAT INAP WARNO HUSADA</h1>
        <h2>LAPORAN ANALYTICS KUNJUNGAN PASIEN & PENDAPATAN</h2>
        <p>Periode: {{ $summary['selected_period_label'] }} | Dicetak: {{ date('d F Y H:i') }}</p>
    </div>

    @php
        function fmtPdf($val) {
            if ($val === null) return 'Rp 0';
            return 'Rp ' . number_format((float) $val, 0, ',', '.');
        }
    @endphp

    <!-- KPI Summary Grid -->
    <table class="stats-grid">
        <tr>
            <td class="stat-card">
                <div class="title">Total Kunjungan</div>
                <div class="value">{{ number_format($summary['total_visits'], 0, ',', '.') }}</div>
                <div class="sub">Pasien Terlayani</div>
            </td>
            <td class="stat-card">
                <div class="title">Total Pendapatan</div>
                <div class="value">{{ fmtPdf($summary['total_revenue']) }}</div>
                <div class="sub">Bruto Terposting</div>
            </td>
            <td class="stat-card">
                <div class="title">Rerata / Visit</div>
                <div class="value">{{ fmtPdf($summary['avg_revenue_per_visit']) }}</div>
                <div class="sub">Per Tiket Layanan</div>
            </td>
            <td class="stat-card">
                <div class="title">Unit & Poli Teramai</div>
                <div class="value" style="font-size: 10px;">{{ $summary['top_unit']['name'] ?? '-' }}</div>
                <div class="sub">Poli: {{ $summary['top_poly']['name'] ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="two-col">
        <tr>
            <!-- Left: Unit Layanan Performance -->
            <td>
                <div class="section-title">Kinerja Unit Layanan</div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Unit Layanan</th>
                            <th class="right">Kunjungan</th>
                            <th class="right">Pendapatan</th>
                            <th class="right">Share %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unit_table as $u)
                        <tr>
                            <td class="bold">{{ $u['name'] }}</td>
                            <td class="right">{{ number_format($u['total_visits'], 0, ',', '.') }}</td>
                            <td class="right bold" style="color: #059669;">{{ fmtPdf($u['total_revenue']) }}</td>
                            <td class="right">{{ $u['revenue_share_pct'] }}%</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>

            <!-- Right: Polyclinic Performance -->
            <td>
                <div class="section-title">Kinerja Poli Layanan</div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Poli Klinik</th>
                            <th>Unit Induk</th>
                            <th class="right">Kunjungan</th>
                            <th class="right">Pendapatan</th>
                            <th class="right">Share %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($poly_table as $p)
                        <tr>
                            <td class="bold">{{ $p['name'] }}</td>
                            <td style="color: #64748b; font-size: 8px;">{{ $p['unit_name'] }}</td>
                            <td class="right">{{ number_format($p['total_visits'], 0, ',', '.') }}</td>
                            <td class="right bold" style="color: #2563eb;">{{ fmtPdf($p['total_revenue']) }}</td>
                            <td class="right">{{ $p['revenue_share_pct'] }}%</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <!-- Timeline Data Summary Table -->
    <div class="section-title" style="margin-top: 10px;">Rincian Tren Timeline ({{ $summary['selected_period_label'] }})</div>
    <table class="report-table">
        <thead>
            <tr>
                <th>Periode Timeline</th>
                <th class="right">Total Kunjungan Pasien</th>
                <th class="right">Total Pendapatan (Rp)</th>
                <th class="right">Rata-Rata / Kunjungan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($overall_timeline as $item)
            <tr>
                <td class="bold">{{ $item['full_label'] }}</td>
                <td class="right">{{ number_format($item['visits'], 0, ',', '.') }}</td>
                <td class="right bold">{{ fmtPdf($item['revenue']) }}</td>
                <td class="right" style="color: #64748b;">{{ fmtPdf($item['avg_per_visit']) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        SimKlinik &copy; {{ date('Y') }} — Klinik Pratama Rawat Inap Warno Husada
    </div>
</body>
</html>
