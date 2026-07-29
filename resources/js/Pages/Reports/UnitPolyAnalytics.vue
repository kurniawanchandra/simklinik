<script setup>
import { ref, computed, watch } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { router } from '@inertiajs/vue3'
import {
  ChartBarIcon,
  UserGroupIcon,
  BanknotesIcon,
  BuildingOfficeIcon,
  ArrowTrendingUpIcon,
  FunnelIcon,
  CalendarIcon,
  MagnifyingGlassIcon,
  ArrowPathIcon,
  PrinterIcon,
  ArrowDownTrayIcon
} from '@heroicons/vue/24/outline'

const props = defineProps({
  filters: Object,
  options: Object,
  summary: Object,
  timeline_labels: Array,
  timeline_full_labels: Array,
  overall_timeline: Array,
  unit_series: Array,
  poly_series: Array,
  unit_table: Array,
  poly_table: Array,
})

// Local Filter state
const filterForm = ref({
  month: props.filters.month,
  month_from: props.filters.month_from || 1,
  month_to: props.filters.month_to || props.filters.month,
  year: props.filters.year,
  timeframe: props.filters.timeframe || 'month',
  service_unit_id: props.filters.service_unit_id || '',
  polyclinic_id: props.filters.polyclinic_id || '',
})

// Active tab view: 'poly' | 'unit' | 'overall'
const activeTab = ref(props.filters.timeframe === 'range' ? 'poly' : 'unit')

// Metric selection inside unit/poly views: 'visits' | 'revenue'
const selectedMetric = ref('visits')

// Hidden series toggle state (maps series ID to boolean)
const hiddenSeries = ref({})

// Poly search query
const polySearch = ref('')

// Tooltip state
const hoveredPoint = ref(null)

const applyFilters = () => {
  router.get('/accounting/reports/unit-poly-analytics', filterForm.value, {
    preserveState: true,
    preserveScroll: true,
  })
}

const setPresetRange = (preset) => {
  filterForm.value.timeframe = 'range'
  const currentMonth = props.filters.month || new Date().getMonth() + 1
  if (preset === 'last3') {
    filterForm.value.month_from = Math.max(1, currentMonth - 2)
    filterForm.value.month_to = currentMonth
  } else if (preset === 'last6') {
    filterForm.value.month_from = Math.max(1, currentMonth - 5)
    filterForm.value.month_to = currentMonth
  } else if (preset === 'fullYear') {
    filterForm.value.timeframe = 'year'
  }
  applyFilters()
}

const resetFilters = () => {
  const nowM = new Date().getMonth() + 1
  filterForm.value = {
    month: nowM,
    month_from: Math.max(1, nowM - 5),
    month_to: nowM,
    year: new Date().getFullYear(),
    timeframe: 'month',
    service_unit_id: '',
    polyclinic_id: '',
  }
  applyFilters()
}

const toggleSeriesVisibility = (id) => {
  hiddenSeries.value[id] = !hiddenSeries.value[id]
}

const formatCurrency = (val) => {
  if (val === null || val === undefined) return 'Rp 0'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(val)
}

const formatNumber = (val) => {
  if (val === null || val === undefined) return '0'
  return new Intl.NumberFormat('id-ID').format(val)
}

// Open PDF stream in new tab
const downloadPdf = () => {
  const params = new URLSearchParams()
  if (filterForm.value.timeframe) params.append('timeframe', filterForm.value.timeframe)
  if (filterForm.value.month) params.append('month', filterForm.value.month)
  if (filterForm.value.month_from) params.append('month_from', filterForm.value.month_from)
  if (filterForm.value.month_to) params.append('month_to', filterForm.value.month_to)
  if (filterForm.value.year) params.append('year', filterForm.value.year)
  if (filterForm.value.service_unit_id) params.append('service_unit_id', filterForm.value.service_unit_id)
  if (filterForm.value.polyclinic_id) params.append('polyclinic_id', filterForm.value.polyclinic_id)

  window.open(`/accounting/reports/unit-poly-analytics/print?${params.toString()}`, '_blank')
}

// Print page via browser PDF dialog
const printPage = () => {
  window.print()
}

// Available polyclinics filtered by selected service unit option
const filteredPolyOptions = computed(() => {
  if (!filterForm.value.service_unit_id) return props.options.polyclinics || []
  return (props.options.polyclinics || []).filter(
    p => p.service_unit_id == filterForm.value.service_unit_id
  )
})

// Chart dimensions
const chartWidth = 900
const chartHeight = 360
const padding = { top: 30, right: 30, bottom: 45, left: 65 }
const innerWidth = chartWidth - padding.left - padding.right
const innerHeight = chartHeight - padding.top - padding.bottom

// Computed Chart Data based on active tab and metric
const activeSeriesList = computed(() => {
  if (activeTab.value === 'unit') {
    return props.unit_series || []
  } else if (activeTab.value === 'poly') {
    return props.poly_series || []
  }
  return []
})

// Calculate max value for active chart scale
const maxValue = computed(() => {
  if (activeTab.value === 'overall') {
    const data = props.overall_timeline || []
    const val = Math.max(...data.map(d => selectedMetric.value === 'revenue' ? d.revenue : d.visits), 1)
    return val === 0 ? 1 : val * 1.15
  }

  let max = 0
  const series = activeSeriesList.value.filter(s => !hiddenSeries.value[s.id])
  series.forEach(s => {
    const arr = selectedMetric.value === 'revenue' ? s.revenue_series : s.visits_series
    const seriesMax = Math.max(...(arr || [0]), 0)
    if (seriesMax > max) max = seriesMax
  })
  return max === 0 ? 1 : max * 1.15
})

// Y-Axis tick labels
const yAxisTicks = computed(() => {
  const max = maxValue.value
  const count = 5
  const ticks = []
  for (let i = 0; i <= count; i++) {
    const value = (max / count) * i
    const y = padding.top + innerHeight - (i / count) * innerHeight
    ticks.push({
      value,
      y,
      label: selectedMetric.value === 'revenue'
        ? (value >= 1000000 ? `${(value / 1000000).toFixed(1)}M` : `${(value / 1000).toFixed(0)}k`)
        : Math.round(value).toLocaleString('id-ID')
    })
  }
  return ticks
})

// Helper to convert series data array into SVG path string
const getSvgPath = (dataArray) => {
  if (!dataArray || dataArray.length === 0) return ''
  const max = maxValue.value
  const len = dataArray.length

  const points = dataArray.map((val, idx) => {
    const x = padding.left + (idx / Math.max(len - 1, 1)) * innerWidth
    const y = padding.top + innerHeight - (Math.max(val, 0) / max) * innerHeight
    return { x, y }
  })

  if (points.length === 1) return `M ${points[0].x} ${points[0].y}`

  // Build Smooth Bezier Path
  let d = `M ${points[0].x} ${points[0].y}`
  for (let i = 0; i < points.length - 1; i++) {
    const curr = points[i]
    const next = points[i + 1]
    const cx = (curr.x + next.x) / 2
    d += ` C ${cx} ${curr.y}, ${cx} ${next.y}, ${next.x} ${next.y}`
  }
  return d
}

// Compute all point coordinates for active series
const calculatedSeriesPoints = computed(() => {
  const max = maxValue.value
  const len = (props.timeline_labels || []).length

  return activeSeriesList.value
    .filter(s => !hiddenSeries.value[s.id])
    .map(s => {
      const dataArr = selectedMetric.value === 'revenue' ? s.revenue_series : s.visits_series
      const points = (dataArr || []).map((val, idx) => {
        const x = padding.left + (idx / Math.max(len - 1, 1)) * innerWidth
        const y = padding.top + innerHeight - (Math.max(val, 0) / max) * innerHeight
        return {
          x,
          y,
          value: val,
          idx,
          label: props.timeline_labels[idx],
          full_label: props.timeline_full_labels[idx],
          seriesName: s.name,
          color: s.color,
          unit_name: s.unit_name
        }
      })
      return {
        ...s,
        path: getSvgPath(dataArr),
        points
      }
    })
})

// Overall Timeline Chart Points
const overallChartPoints = computed(() => {
  const data = props.overall_timeline || []
  const max = maxValue.value
  const len = data.length

  return data.map((d, idx) => {
    const val = selectedMetric.value === 'revenue' ? d.revenue : d.visits
    const x = padding.left + (idx / Math.max(len - 1, 1)) * innerWidth
    const y = padding.top + innerHeight - (Math.max(val, 0) / max) * innerHeight
    return {
      x,
      y,
      val,
      item: d,
      idx
    }
  })
})

const overallSvgPath = computed(() => {
  const arr = (props.overall_timeline || []).map(d => selectedMetric.value === 'revenue' ? d.revenue : d.visits)
  return getSvgPath(arr)
})

// Filter poly table by search input
const filteredPolyTable = computed(() => {
  if (!polySearch.value) return props.poly_table || []
  const q = polySearch.value.toLowerCase()
  return (props.poly_table || []).filter(
    p => p.name.toLowerCase().includes(q) || p.unit_name.toLowerCase().includes(q)
  )
})
</script>

<template>
  <AppLayout>
    <template #header>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight">Analytics Kunjungan & Pendapatan Poli Klinik</h1>
          <p class="text-xs text-slate-500 mt-0.5">Visualisasi Line Chart tren harian/bulanan kunjungan pasien dan pendapatan per Poli & Unit Layanan</p>
        </div>
        <div class="flex items-center gap-2 print:hidden">
          <button
            @click="downloadPdf"
            class="bg-rose-600 text-white px-3.5 py-1.5 rounded-xl text-xs font-semibold flex items-center gap-1.5 hover:bg-rose-700 shadow-sm transition-all"
          >
            <ArrowDownTrayIcon class="w-4 h-4" /> Download PDF
          </button>
          <button
            @click="printPage"
            class="bg-slate-800 text-white px-3.5 py-1.5 rounded-xl text-xs font-semibold flex items-center gap-1.5 hover:bg-slate-900 shadow-sm transition-all"
          >
            <PrinterIcon class="w-4 h-4 text-emerald-400" /> Cetak Grafik
          </button>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Filter Bar Card -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 print:hidden">
        <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
          <div class="flex items-center gap-2 text-slate-700 font-semibold text-xs uppercase tracking-wider">
            <FunnelIcon class="w-4 h-4 text-emerald-600" /> Filter & Mode Periode Bulan ke Bulan
          </div>

          <!-- Quick Presets -->
          <div class="flex items-center gap-1.5">
            <span class="text-[11px] font-medium text-slate-400 hidden md:inline">Pintasan:</span>
            <button
              @click="setPresetRange('last3')"
              class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 rounded-lg transition-all"
            >
              3 Bulan Terakhir
            </button>
            <button
              @click="setPresetRange('last6')"
              class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 rounded-lg transition-all"
            >
              6 Bulan Terakhir
            </button>
            <button
              @click="setPresetRange('fullYear')"
              class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 rounded-lg transition-all"
            >
              1 Tahun Penuh
            </button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
          <!-- Timeframe Mode -->
          <div class="lg:col-span-1">
            <label class="block text-xs font-medium text-slate-600 mb-1">Tipe Periode</label>
            <select
              v-model="filterForm.timeframe"
              @change="applyFilters"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
            >
              <option value="range">Rentang Bulan ke Bulan (Multi-Bulan)</option>
              <option value="month">Harian (Per Tanggal dalam 1 Bulan)</option>
              <option value="year">Bulanan 1 Tahun Penuh</option>
            </select>
          </div>

          <!-- SINGLE MONTH MODE (If timeframe == 'month') -->
          <div v-if="filterForm.timeframe === 'month'" class="lg:col-span-1">
            <label class="block text-xs font-medium text-slate-600 mb-1">Pilih Bulan</label>
            <select
              v-model="filterForm.month"
              @change="applyFilters"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
            >
              <option v-for="m in options.months" :key="m.value" :value="m.value">{{ m.label }}</option>
            </select>
          </div>

          <!-- MONTH TO MONTH RANGE MODE (If timeframe == 'range') -->
          <template v-if="filterForm.timeframe === 'range'">
            <div class="lg:col-span-1">
              <label class="block text-xs font-medium text-slate-600 mb-1">Dari Bulan</label>
              <select
                v-model="filterForm.month_from"
                @change="applyFilters"
                class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
              >
                <option v-for="m in options.months" :key="m.value" :value="m.value">{{ m.label }}</option>
              </select>
            </div>

            <div class="lg:col-span-1">
              <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Bulan</label>
              <select
                v-model="filterForm.month_to"
                @change="applyFilters"
                class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
              >
                <option v-for="m in options.months" :key="m.value" :value="m.value">{{ m.label }}</option>
              </select>
            </div>
          </template>

          <!-- Year Select -->
          <div class="lg:col-span-1">
            <label class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
            <select
              v-model="filterForm.year"
              @change="applyFilters"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
            >
              <option v-for="y in options.years" :key="y" :value="y">{{ y }}</option>
            </select>
          </div>

          <!-- Unit Layanan Filter -->
          <div class="lg:col-span-1">
            <label class="block text-xs font-medium text-slate-600 mb-1">Filter Unit Layanan</label>
            <select
              v-model="filterForm.service_unit_id"
              @change="() => { filterForm.polyclinic_id = ''; applyFilters(); }"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
            >
              <option value="">Semua Unit Layanan</option>
              <option v-for="u in options.service_units" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
          </div>

          <!-- Poli Layanan Filter -->
          <div class="lg:col-span-1">
            <label class="block text-xs font-medium text-slate-600 mb-1">Filter Spesifik Poli</label>
            <select
              v-model="filterForm.polyclinic_id"
              @change="applyFilters"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
            >
              <option value="">Semua Poli Layanan</option>
              <option v-for="p in filteredPolyOptions" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
          </div>
        </div>

        <div class="flex justify-end mt-3 pt-2 border-t border-slate-100">
          <button @click="resetFilters" class="text-xs text-slate-500 hover:text-slate-700 flex items-center gap-1 font-medium transition-colors">
            <ArrowPathIcon class="w-3.5 h-3.5" /> Reset Filter Periode
          </button>
        </div>
      </div>

      <!-- Key Metrics Stat Cards Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Stat 1: Total Kunjungan Pasien -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center gap-4 hover:border-emerald-300 transition-all">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-400 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 flex-shrink-0">
            <UserGroupIcon class="w-6 h-6" />
          </div>
          <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Kunjungan Pasien</p>
            <h3 class="text-2xl font-bold text-slate-800 mt-0.5">{{ formatNumber(summary.total_visits) }} <span class="text-xs font-normal text-slate-500">pasien</span></h3>
            <p class="text-xs text-emerald-600 font-medium mt-1">Volume layanan terdaftar</p>
          </div>
        </div>

        <!-- Stat 2: Total Pendapatan Klinik -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center gap-4 hover:border-blue-300 transition-all">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-cyan-400 text-white flex items-center justify-center shadow-lg shadow-blue-500/20 flex-shrink-0">
            <BanknotesIcon class="w-6 h-6" />
          </div>
          <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Pendapatan</p>
            <h3 class="text-2xl font-bold text-slate-800 mt-0.5">{{ formatCurrency(summary.total_revenue) }}</h3>
            <p class="text-xs text-blue-600 font-medium mt-1">Omset bruto terposting</p>
          </div>
        </div>

        <!-- Stat 3: Rerata Pendapatan per Kunjungan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center gap-4 hover:border-violet-300 transition-all">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-violet-600 to-purple-400 text-white flex items-center justify-center shadow-lg shadow-violet-500/20 flex-shrink-0">
            <ArrowTrendingUpIcon class="w-6 h-6" />
          </div>
          <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Rata-Rata / Pasien</p>
            <h3 class="text-xl font-bold text-slate-800 mt-0.5">{{ formatCurrency(summary.avg_revenue_per_visit) }}</h3>
            <p class="text-xs text-violet-600 font-medium mt-1">Nilai per tiket kunjungan</p>
          </div>
        </div>

        <!-- Stat 4: Top Unit & Poli Layanan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center gap-4 hover:border-amber-300 transition-all">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-500 to-orange-400 text-white flex items-center justify-center shadow-lg shadow-amber-500/20 flex-shrink-0">
            <BuildingOfficeIcon class="w-6 h-6" />
          </div>
          <div class="min-w-0">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Unit & Poli Teramai</p>
            <p class="text-sm font-bold text-slate-800 truncate mt-0.5">{{ summary.top_unit?.name || '-' }}</p>
            <p class="text-xs text-amber-600 font-medium truncate mt-0.5">Top Poli: {{ summary.top_poly?.name || '-' }}</p>
          </div>
        </div>
      </div>

      <!-- Main Interactive Line Chart Section -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        <!-- Header Controls & View Switcher -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-4">
          <!-- View Tabs -->
          <div class="flex items-center bg-slate-100 p-1 rounded-xl print:hidden">
            <button
              @click="activeTab = 'poly'"
              :class="[
                'px-4 py-2 text-xs font-bold rounded-lg transition-all',
                activeTab === 'poly' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              📍 Grafik Poli Klinik (Bulan ke Bulan)
            </button>
            <button
              @click="activeTab = 'unit'"
              :class="[
                'px-4 py-2 text-xs font-bold rounded-lg transition-all',
                activeTab === 'unit' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              🏢 Grafik Unit Layanan
            </button>
            <button
              @click="activeTab = 'overall'"
              :class="[
                'px-4 py-2 text-xs font-bold rounded-lg transition-all',
                activeTab === 'overall' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              📊 Trend Overall Klinik
            </button>
          </div>

          <!-- Metric Switcher Button Group -->
          <div class="flex items-center gap-2">
            <span class="text-xs font-semibold text-slate-500 hidden sm:inline">Metrik Grafik:</span>
            <div class="flex bg-slate-100 p-1 rounded-xl">
              <button
                @click="selectedMetric = 'visits'"
                :class="[
                  'px-3 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5',
                  selectedMetric === 'visits' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-900/20' : 'text-slate-600 hover:text-slate-900'
                ]"
              >
                👥 Besaran Kunjungan Pasien
              </button>
              <button
                @click="selectedMetric = 'revenue'"
                :class="[
                  'px-3 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5',
                  selectedMetric === 'revenue' ? 'bg-blue-600 text-white shadow-md shadow-blue-900/20' : 'text-slate-600 hover:text-slate-900'
                ]"
              >
                💰 Total Pendapatan (Rp)
              </button>
            </div>
          </div>
        </div>

        <!-- Series Legend Toggles (For Unit and Poly modes) -->
        <div v-if="activeTab !== 'overall'" class="flex flex-wrap items-center gap-2 bg-slate-50 p-3 rounded-xl border border-slate-100">
          <span class="text-xs font-semibold text-slate-500 mr-1">Tampilkan/Sembunyikan Garis Poli/Unit:</span>
          <button
            v-for="s in activeSeriesList"
            :key="s.id"
            @click="toggleSeriesVisibility(s.id)"
            :class="[
              'inline-flex items-center gap-2 px-3 py-1 rounded-lg text-xs font-semibold border transition-all cursor-pointer select-none',
              hiddenSeries[s.id]
                ? 'bg-slate-100 text-slate-400 border-slate-200 line-through opacity-60'
                : 'bg-white text-slate-700 border-slate-200 shadow-2xs hover:border-slate-300'
            ]"
          >
            <span class="w-3 h-3 rounded-full flex-shrink-0" :style="{ backgroundColor: s.color.stroke }"></span>
            <span>{{ s.name }}</span>
            <span class="text-slate-400 font-mono text-[10px]">
              ({{ selectedMetric === 'revenue' ? formatCurrency(s.total_revenue) : `${s.total_visits} v` }})
            </span>
          </button>
        </div>

        <!-- SVG Line Chart Canvas Container -->
        <div class="relative w-full overflow-x-auto custom-scrollbar">
          <div class="min-w-[700px] relative">
            <svg :viewBox="`0 0 ${chartWidth} ${chartHeight}`" class="w-full h-auto overflow-visible select-none">
              <defs>
                <!-- Gradients for overall chart -->
                <linearGradient id="overallAreaGrad" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#10B981" stop-opacity="0.25" />
                  <stop offset="100%" stop-color="#10B981" stop-opacity="0.0" />
                </linearGradient>
              </defs>

              <!-- Grid Horizontal Lines -->
              <g class="grid-lines">
                <line
                  v-for="tick in yAxisTicks"
                  :key="tick.y"
                  :x1="padding.left"
                  :y1="tick.y"
                  :x2="padding.left + innerWidth"
                  :y2="tick.y"
                  stroke="#E2E8F0"
                  stroke-dasharray="4,4"
                  stroke-width="1"
                />
              </g>

              <!-- Y-Axis Ticks Text -->
              <g class="y-axis-labels">
                <text
                  v-for="tick in yAxisTicks"
                  :key="tick.y"
                  :x="padding.left - 12"
                  :y="tick.y + 4"
                  text-anchor="end"
                  class="text-[11px] fill-slate-400 font-medium"
                >
                  {{ tick.label }}
                </text>
              </g>

              <!-- X-Axis Labels -->
              <g class="x-axis-labels">
                <text
                  v-for="(label, idx) in timeline_labels"
                  :key="idx"
                  v-show="timeline_labels.length <= 12 || idx % Math.ceil(timeline_labels.length / 10) === 0 || idx === timeline_labels.length - 1"
                  :x="padding.left + (idx / Math.max(timeline_labels.length - 1, 1)) * innerWidth"
                  :y="chartHeight - 12"
                  text-anchor="middle"
                  class="text-[11px] fill-slate-500 font-semibold"
                >
                  {{ label }}
                </text>
              </g>

              <!-- OVERALL TAB LINE CHART -->
              <g v-if="activeTab === 'overall'">
                <!-- Fill Area under curve -->
                <path
                  v-if="overallSvgPath"
                  :d="`${overallSvgPath} L ${padding.left + innerWidth} ${padding.top + innerHeight} L ${padding.left} ${padding.top + innerHeight} Z`"
                  fill="url(#overallAreaGrad)"
                />

                <!-- Stroke Line -->
                <path
                  :d="overallSvgPath"
                  fill="none"
                  stroke="#10B981"
                  stroke-width="3"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />

                <!-- Data Point Dots -->
                <g v-for="pt in overallChartPoints" :key="pt.idx">
                  <circle
                    :cx="pt.x"
                    :cy="pt.y"
                    r="4.5"
                    fill="#10B981"
                    stroke="#FFFFFF"
                    stroke-width="2"
                    class="transition-all duration-150 hover:r-6 cursor-pointer"
                    @mouseenter="hoveredPoint = {
                      x: pt.x,
                      y: pt.y,
                      label: pt.item.full_label,
                      seriesName: 'Overall Klinik',
                      valStr: selectedMetric === 'revenue' ? formatCurrency(pt.item.revenue) : `${formatNumber(pt.item.visits)} Kunjungan`,
                      subValStr: selectedMetric === 'revenue' ? `${formatNumber(pt.item.visits)} Pasien` : formatCurrency(pt.item.revenue),
                      color: '#10B981'
                    }"
                    @mouseleave="hoveredPoint = null"
                  />
                </g>
              </g>

              <!-- MULTI SERIES LINE CHARTS (POLY / UNIT) -->
              <g v-else>
                <g v-for="series in calculatedSeriesPoints" :key="series.id">
                  <!-- Line Path -->
                  <path
                    :d="series.path"
                    fill="none"
                    :stroke="series.color.stroke"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="transition-all duration-200"
                  />

                  <!-- Interactive Dots -->
                  <circle
                    v-for="pt in series.points"
                    :key="`${series.id}-${pt.idx}`"
                    :cx="pt.x"
                    :cy="pt.y"
                    r="4.5"
                    :fill="series.color.stroke"
                    stroke="#FFFFFF"
                    stroke-width="2"
                    class="transition-all duration-150 hover:r-6 cursor-pointer"
                    @mouseenter="hoveredPoint = {
                      x: pt.x,
                      y: pt.y,
                      label: pt.full_label,
                      seriesName: pt.seriesName,
                      unitName: pt.unit_name,
                      valStr: selectedMetric === 'revenue' ? formatCurrency(pt.value) : `${formatNumber(pt.value)} Kunjungan`,
                      subValStr: selectedMetric === 'revenue' ? `${formatNumber(series.visits_series[pt.idx])} Kunjungan` : formatCurrency(series.revenue_series[pt.idx]),
                      color: series.color.stroke
                    }"
                    @mouseleave="hoveredPoint = null"
                  />
                </g>
              </g>
            </svg>

            <!-- Floating Hover Tooltip -->
            <div
              v-if="hoveredPoint"
              class="absolute z-20 pointer-events-none transform -translate-x-1/2 -translate-y-full mb-3 bg-slate-900 text-white rounded-xl px-3.5 py-2.5 shadow-2xl border border-slate-700 text-xs min-w-[160px] print:hidden"
              :style="{ left: `${(hoveredPoint.x / chartWidth) * 100}%`, top: `${(hoveredPoint.y / chartHeight) * 100}%` }"
            >
              <div class="flex items-center gap-1.5 pb-1 border-b border-slate-700 text-[11px] text-slate-300">
                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: hoveredPoint.color }"></span>
                <span class="font-bold text-white">{{ hoveredPoint.seriesName }}</span>
              </div>
              <p class="text-[10px] text-slate-400 mt-1">🗓 Periode: {{ hoveredPoint.label }}</p>
              <p class="text-sm font-extrabold text-emerald-400 mt-0.5">{{ hoveredPoint.valStr }}</p>
              <p class="text-[10px] text-slate-300 mt-0.5">Detail: {{ hoveredPoint.subValStr }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Performance Data Breakdown Tables -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Table 1: Rincian Kinerja Poli Layanan (Highlight) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
              <h3 class="font-bold text-slate-800 text-base">Perbandingan Kinerja Poli Layanan</h3>
              <p class="text-xs text-slate-400">Total akumulasi kunjungan & pendapatan per poliklinik</p>
            </div>
            <!-- Search input -->
            <div class="relative min-w-[180px] print:hidden">
              <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" />
              <input
                v-model="polySearch"
                type="text"
                placeholder="Cari nama poli..."
                class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-8 pr-3 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500 focus:bg-white"
              />
            </div>
          </div>

          <div class="overflow-x-auto max-h-[350px] custom-scrollbar">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 sticky top-0 z-10">
                <tr>
                  <th class="py-2.5 px-3">Poli Klinik</th>
                  <th class="py-2.5 px-3">Unit Induk</th>
                  <th class="py-2.5 px-3 text-right">Kunjungan</th>
                  <th class="py-2.5 px-3 text-right">Pendapatan</th>
                  <th class="py-2.5 px-3 text-right">Share (%)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-slate-700">
                <tr v-for="p in filteredPolyTable" :key="p.id" class="hover:bg-slate-50 transition-colors">
                  <td class="py-2.5 px-3 font-bold text-slate-800">
                    <div class="flex items-center gap-2">
                      <span class="w-2 h-2 rounded-full flex-shrink-0" :style="{ backgroundColor: p.color.stroke }"></span>
                      <span>{{ p.name }}</span>
                    </div>
                  </td>
                  <td class="py-2.5 px-3 text-slate-500 text-[11px]">{{ p.unit_name }}</td>
                  <td class="py-2.5 px-3 text-right font-semibold">{{ formatNumber(p.total_visits) }}</td>
                  <td class="py-2.5 px-3 text-right font-bold text-blue-600">{{ formatCurrency(p.total_revenue) }}</td>
                  <td class="py-2.5 px-3 text-right font-semibold text-slate-600">{{ p.revenue_share_pct }}%</td>
                </tr>
                <tr v-if="!filteredPolyTable || filteredPolyTable.length === 0">
                  <td colspan="5" class="py-6 text-center text-slate-400 italic">Tidak ditemukan poli klinik yang sesuai.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Table 2: Rincian Kinerja Unit Layanan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
              <h3 class="font-bold text-slate-800 text-base">Rincian Kinerja Unit Layanan</h3>
              <p class="text-xs text-slate-400">Total akumulasi kunjungan & pendapatan per unit</p>
            </div>
            <span class="text-xs bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full font-bold">
              {{ unit_table.length }} Unit
            </span>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                <tr>
                  <th class="py-2.5 px-3">Unit Layanan</th>
                  <th class="py-2.5 px-3 text-right">Kunjungan</th>
                  <th class="py-2.5 px-3 text-right">Pendapatan (Rp)</th>
                  <th class="py-2.5 px-3 text-right">Share (%)</th>
                  <th class="py-2.5 px-3 text-right">Rerata/Visit</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-slate-700">
                <tr v-for="u in unit_table" :key="u.id" class="hover:bg-slate-50 transition-colors">
                  <td class="py-3 px-3">
                    <div class="flex items-center gap-2">
                      <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" :style="{ backgroundColor: u.color.stroke }"></span>
                      <div>
                        <p class="font-bold text-slate-800">{{ u.name }}</p>
                        <p class="text-[10px] text-slate-400 font-mono">{{ u.code }}</p>
                      </div>
                    </div>
                  </td>
                  <td class="py-3 px-3 text-right font-semibold">{{ formatNumber(u.total_visits) }}</td>
                  <td class="py-3 px-3 text-right font-bold text-emerald-600">{{ formatCurrency(u.total_revenue) }}</td>
                  <td class="py-3 px-3 text-right">
                    <div class="inline-flex items-center gap-1 font-semibold">
                      <span>{{ u.revenue_share_pct }}%</span>
                    </div>
                  </td>
                  <td class="py-3 px-3 text-right text-slate-500 font-mono">{{ formatCurrency(u.avg_per_visit) }}</td>
                </tr>
                <tr v-if="!unit_table || unit_table.length === 0">
                  <td colspan="5" class="py-6 text-center text-slate-400 italic">Tidak ada data transaksi untuk periode ini.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
