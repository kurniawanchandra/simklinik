<?php
namespace App\Http\Controllers;

use App\Models\Polyclinic;
use App\Models\Revenue;
use App\Models\ServiceUnit;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function unitPolyAnalytics(Request $request): Response
    {
        $data = $this->getAnalyticsData($request);
        return Inertia::render('Reports/UnitPolyAnalytics', $data);
    }

    public function printUnitPolyAnalytics(Request $request)
    {
        $data = $this->getAnalyticsData($request);
        $pdf = Pdf::loadView('pdf.unit_poly_analytics', $data)
            ->setPaper('a4', 'landscape');

        $periodLabel = str_replace(' ', '-', $data['summary']['selected_period_label']);
        return $pdf->stream("Laporan-Analytics-Unit-Poli-{$periodLabel}.pdf");
    }

    private function getAnalyticsData(Request $request): array
    {
        $selectedMonth = (int) $request->input('month', now()->month);
        $selectedMonthFrom = (int) $request->input('month_from', max(1, $selectedMonth - 5));
        $selectedMonthTo = (int) $request->input('month_to', $selectedMonth);
        $selectedYear = (int) $request->input('year', now()->year);
        $timeframe = $request->input('timeframe', 'month'); // 'month', 'year', 'range'
        $selectedUnitId = $request->input('service_unit_id');
        $selectedPolyId = $request->input('polyclinic_id');

        // Sanitize month range
        if ($selectedMonthFrom > $selectedMonthTo) {
            $temp = $selectedMonthFrom;
            $selectedMonthFrom = $selectedMonthTo;
            $selectedMonthTo = $temp;
        }

        $serviceUnits = ServiceUnit::with(['polyclinics' => fn($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->get();

        $query = Revenue::query()->where('status', '!=', 'void');

        if ($selectedUnitId) {
            $query->where('service_unit_id', $selectedUnitId);
        }

        if ($selectedPolyId) {
            $query->where('polyclinic_id', $selectedPolyId);
        }

        // Palette for visual series lines
        $colors = [
            ['stroke' => '#10B981', 'fill' => '#10B98120', 'bg' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-700', 'text' => 'text-emerald-600'], // Emerald
            ['stroke' => '#3B82F6', 'fill' => '#3B82F620', 'bg' => 'bg-blue-500', 'badge' => 'bg-blue-100 text-blue-700', 'text' => 'text-blue-600'], // Blue
            ['stroke' => '#8B5CF6', 'fill' => '#8B5CF620', 'bg' => 'bg-violet-500', 'badge' => 'bg-violet-100 text-violet-700', 'text' => 'text-violet-600'], // Violet
            ['stroke' => '#F59E0B', 'fill' => '#F59E0B20', 'bg' => 'bg-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'text' => 'text-amber-600'], // Amber
            ['stroke' => '#EC4899', 'fill' => '#EC489920', 'bg' => 'bg-pink-500', 'badge' => 'bg-pink-100 text-pink-700', 'text' => 'text-pink-600'], // Pink
            ['stroke' => '#06B6D4', 'fill' => '#06B6D420', 'bg' => 'bg-cyan-500', 'badge' => 'bg-cyan-100 text-cyan-700', 'text' => 'text-cyan-600'], // Cyan
            ['stroke' => '#F97316', 'fill' => '#F9731620', 'bg' => 'bg-orange-500', 'badge' => 'bg-orange-100 text-orange-700', 'text' => 'text-orange-600'], // Orange
            ['stroke' => '#6366F1', 'fill' => '#6366F120', 'bg' => 'bg-indigo-500', 'badge' => 'bg-indigo-100 text-indigo-700', 'text' => 'text-indigo-600'], // Indigo
        ];

        // Build Timeline slots
        $timelineSlots = [];
        if ($timeframe === 'year') {
            for ($m = 1; $m <= 12; $m++) {
                $cDate = Carbon::createFromDate($selectedYear, $m, 1);
                $timelineSlots[] = [
                    'key' => sprintf('%04d-%02d', $selectedYear, $m),
                    'label' => $cDate->translatedFormat('M Y'),
                    'full_label' => $cDate->translatedFormat('F Y'),
                ];
            }
            $query->whereYear('transaction_date', $selectedYear);
        } elseif ($timeframe === 'range') {
            for ($m = $selectedMonthFrom; $m <= $selectedMonthTo; $m++) {
                $cDate = Carbon::createFromDate($selectedYear, $m, 1);
                $timelineSlots[] = [
                    'key' => sprintf('%04d-%02d', $selectedYear, $m),
                    'label' => $cDate->translatedFormat('M Y'),
                    'full_label' => $cDate->translatedFormat('F Y'),
                ];
            }
            $query->whereYear('transaction_date', $selectedYear)
                ->whereMonth('transaction_date', '>=', $selectedMonthFrom)
                ->whereMonth('transaction_date', '<=', $selectedMonthTo);
        } else {
            // Default month timeframe (daily breakdown in single month)
            $targetDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1);
            $daysInMonth = $targetDate->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateStr = sprintf('%04d-%02d-%02d', $selectedYear, $selectedMonth, $d);
                $timelineSlots[] = [
                    'key' => $dateStr,
                    'label' => sprintf('%02d %s', $d, $targetDate->shortMonthName),
                    'full_label' => sprintf('%02d %s %04d', $d, $targetDate->translatedFormat('F'), $selectedYear),
                ];
            }
            $query->whereYear('transaction_date', $selectedYear)
                ->whereMonth('transaction_date', $selectedMonth);
        }

        $revenues = $query->with(['serviceUnit', 'polyclinic'])->get();

        // 1. Overall Combined Metrics
        $totalVisits = $revenues->count();
        $totalRevenue = (float) $revenues->sum('total_amount');
        $avgRevenuePerVisit = $totalVisits > 0 ? $totalRevenue / $totalVisits : 0;

        // Combined Overall Timeline Data
        $overallTimeline = [];
        foreach ($timelineSlots as $slot) {
            $slotRevenues = $revenues->filter(function ($r) use ($timeframe, $slot) {
                $dateFormatted = ($timeframe === 'year' || $timeframe === 'range')
                    ? $r->transaction_date->format('Y-m')
                    : $r->transaction_date->format('Y-m-d');
                return $dateFormatted === $slot['key'];
            });

            $visits = $slotRevenues->count();
            $rev = (float) $slotRevenues->sum('total_amount');

            $overallTimeline[] = [
                'key' => $slot['key'],
                'label' => $slot['label'],
                'full_label' => $slot['full_label'],
                'visits' => $visits,
                'revenue' => $rev,
                'avg_per_visit' => $visits > 0 ? $rev / $visits : 0,
            ];
        }

        // 2. Unit Layanan Breakdown & Line Chart Data
        $unitChartSeries = [];
        $unitTableData = [];

        foreach ($serviceUnits as $idx => $unit) {
            $color = $colors[$idx % count($colors)];
            $unitRevenues = $revenues->filter(fn($r) => $r->service_unit_id == $unit->id || strtolower($r->unit) === strtolower($unit->code));

            $unitTotalVisits = $unitRevenues->count();
            $unitTotalRevenue = (float) $unitRevenues->sum('total_amount');

            $seriesVisits = [];
            $seriesRevenue = [];

            foreach ($timelineSlots as $slot) {
                $slotRevenues = $unitRevenues->filter(function ($r) use ($timeframe, $slot) {
                    $dateFormatted = ($timeframe === 'year' || $timeframe === 'range')
                        ? $r->transaction_date->format('Y-m')
                        : $r->transaction_date->format('Y-m-d');
                    return $dateFormatted === $slot['key'];
                });

                $visits = $slotRevenues->count();
                $rev = (float) $slotRevenues->sum('total_amount');

                $seriesVisits[] = $visits;
                $seriesRevenue[] = $rev;
            }

            $unitChartSeries[] = [
                'id' => $unit->id,
                'name' => $unit->name,
                'code' => $unit->code,
                'color' => $color,
                'total_visits' => $unitTotalVisits,
                'total_revenue' => $unitTotalRevenue,
                'visits_series' => $seriesVisits,
                'revenue_series' => $seriesRevenue,
            ];

            $unitTableData[] = [
                'id' => $unit->id,
                'name' => $unit->name,
                'code' => $unit->code,
                'color' => $color,
                'total_visits' => $unitTotalVisits,
                'total_revenue' => $unitTotalRevenue,
                'visit_share_pct' => $totalVisits > 0 ? round(($unitTotalVisits / $totalVisits) * 100, 1) : 0,
                'revenue_share_pct' => $totalRevenue > 0 ? round(($unitTotalRevenue / $totalRevenue) * 100, 1) : 0,
                'avg_per_visit' => $unitTotalVisits > 0 ? round($unitTotalRevenue / $unitTotalVisits, 0) : 0,
            ];
        }

        // Sort unit table by revenue desc
        usort($unitTableData, fn($a, $b) => $b['total_revenue'] <=> $a['total_revenue']);

        // 3. Polyclinic Breakdown & Line Chart Data
        $polyclinics = Polyclinic::with('serviceUnit')->where('is_active', true)->get();
        $polyChartSeries = [];
        $polyTableData = [];

        foreach ($polyclinics as $idx => $poly) {
            $color = $colors[$idx % count($colors)];
            $polyRevenues = $revenues->filter(function ($r) use ($poly) {
                return $r->polyclinic_id == $poly->id ||
                    ($r->poly_name && strcasecmp(trim($r->poly_name), trim($poly->name)) === 0);
            });

            $polyTotalVisits = $polyRevenues->count();
            $polyTotalRevenue = (float) $polyRevenues->sum('total_amount');

            $seriesVisits = [];
            $seriesRevenue = [];

            foreach ($timelineSlots as $slot) {
                $slotRevenues = $polyRevenues->filter(function ($r) use ($timeframe, $slot) {
                    $dateFormatted = ($timeframe === 'year' || $timeframe === 'range')
                        ? $r->transaction_date->format('Y-m')
                        : $r->transaction_date->format('Y-m-d');
                    return $dateFormatted === $slot['key'];
                });

                $seriesVisits[] = $slotRevenues->count();
                $seriesRevenue[] = (float) $slotRevenues->sum('total_amount');
            }

            if ($polyTotalVisits > 0 || $selectedPolyId == $poly->id) {
                $polyChartSeries[] = [
                    'id' => $poly->id,
                    'name' => $poly->name,
                    'unit_name' => $poly->serviceUnit?->name ?? 'Unit Lainnya',
                    'color' => $color,
                    'total_visits' => $polyTotalVisits,
                    'total_revenue' => $polyTotalRevenue,
                    'visits_series' => $seriesVisits,
                    'revenue_series' => $seriesRevenue,
                ];

                $polyTableData[] = [
                    'id' => $poly->id,
                    'name' => $poly->name,
                    'unit_name' => $poly->serviceUnit?->name ?? 'Unit Lainnya',
                    'color' => $color,
                    'total_visits' => $polyTotalVisits,
                    'total_revenue' => $polyTotalRevenue,
                    'visit_share_pct' => $totalVisits > 0 ? round(($polyTotalVisits / $totalVisits) * 100, 1) : 0,
                    'revenue_share_pct' => $totalRevenue > 0 ? round(($polyTotalRevenue / $totalRevenue) * 100, 1) : 0,
                    'avg_per_visit' => $polyTotalVisits > 0 ? round($polyTotalRevenue / $polyTotalVisits, 0) : 0,
                ];
            }
        }

        // Sort poly table by revenue desc
        usort($polyTableData, fn($a, $b) => $b['total_revenue'] <=> $a['total_revenue']);

        // Month selector options (12 months)
        $monthOptions = [];
        for ($m = 1; $m <= 12; $m++) {
            $mDate = Carbon::createFromDate($selectedYear, $m, 1);
            $monthOptions[] = [
                'value' => $m,
                'label' => $mDate->translatedFormat('F'),
            ];
        }

        // Year options (last 3 years to next year)
        $yearOptions = range(now()->year - 2, now()->year + 1);

        $topUnit = count($unitTableData) > 0 ? $unitTableData[0] : null;
        $topPoly = count($polyTableData) > 0 ? $polyTableData[0] : null;

        // Label for period description
        $selectedPeriodLabel = match ($timeframe) {
            'year' => "Tahun {$selectedYear}",
            'range' => "Rentang " . Carbon::createFromDate($selectedYear, $selectedMonthFrom, 1)->translatedFormat('M') . " - " . Carbon::createFromDate($selectedYear, $selectedMonthTo, 1)->translatedFormat('M Y'),
            default => Carbon::createFromDate($selectedYear, $selectedMonth, 1)->translatedFormat('F Y'),
        };

        return [
            'filters' => [
                'month' => $selectedMonth,
                'month_from' => $selectedMonthFrom,
                'month_to' => $selectedMonthTo,
                'year' => $selectedYear,
                'timeframe' => $timeframe,
                'service_unit_id' => $selectedUnitId ? (int) $selectedUnitId : null,
                'polyclinic_id' => $selectedPolyId ? (int) $selectedPolyId : null,
            ],
            'options' => [
                'months' => $monthOptions,
                'years' => $yearOptions,
                'service_units' => $serviceUnits,
                'polyclinics' => $polyclinics,
            ],
            'summary' => [
                'total_visits' => $totalVisits,
                'total_revenue' => $totalRevenue,
                'avg_revenue_per_visit' => round($avgRevenuePerVisit, 0),
                'top_unit' => $topUnit,
                'top_poly' => $topPoly,
                'selected_period_label' => $selectedPeriodLabel,
            ],
            'timeline_labels' => array_column($timelineSlots, 'label'),
            'timeline_full_labels' => array_column($timelineSlots, 'full_label'),
            'overall_timeline' => $overallTimeline,
            'unit_series' => $unitChartSeries,
            'poly_series' => $polyChartSeries,
            'unit_table' => $unitTableData,
            'poly_table' => $polyTableData,
        ];
    }
}
