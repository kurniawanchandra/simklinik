<script setup>
import { reactive, ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { router, Link } from '@inertiajs/vue3'
import { 
  FunnelIcon, ArrowPathIcon, PrinterIcon,
  DocumentTextIcon, CalculatorIcon, BanknotesIcon,
  MagnifyingGlassIcon, CheckIcon, InformationCircleIcon,
  ChartPieIcon, ChartBarIcon, ChevronUpIcon, ChevronDownIcon
} from '@heroicons/vue/24/outline'
import { formatCurrency, formatDate } from '@/Utils/formatters'

const props = defineProps({
  lines: Object,
  summary: Object,
  expense_accounts: Array,
  filters: Object,
})

const selectedLineModal = ref(null)
const showChartWidget = ref(true)
const activeChartTab = ref('doughnut') // 'doughnut' or 'line'
const hoveredSlice = ref(null)
const hoveredLinePoint = ref(null)

const filters = reactive({
  search: props.filters.search || '',
  account_id: props.filters.account_id || '',
  status: props.filters.status || '',
  date_from: props.filters.date_from || '',
  date_to: props.filters.date_to || '',
})

const applyFilters = () => {
  router.get('/accounting/reports/expense-detail', filters, { preserveState: true, replace: true })
}

const selectAccount = (accId) => {
  filters.account_id = filters.account_id === accId ? '' : accId
  applyFilters()
}

const resetFilters = () => {
  Object.assign(filters, { search: '', account_id: '', status: '', date_from: '', date_to: '' })
  applyFilters()
}

const printPdf = () => {
  const params = new URLSearchParams()
  if (filters.search) params.append('search', filters.search)
  if (filters.account_id) params.append('account_id', filters.account_id)
  if (filters.status) params.append('status', filters.status)
  if (filters.date_from) params.append('date_from', filters.date_from)
  if (filters.date_to) params.append('date_to', filters.date_to)

  window.open(`/accounting/reports/expense-detail/print?${params.toString()}`, '_blank')
}

const statusColor = {
  draft: 'bg-slate-100 text-slate-600',
  posted: 'bg-emerald-100 text-emerald-700',
  void: 'bg-red-100 text-red-700',
}

const sourceLabel = {
  expense: 'Pengeluaran Direct',
  petty_cash: 'Kas Kecil',
  payroll: 'Penggajian',
  manual: 'Jurnal Manual',
}

// Doughnut Chart Geometry & Calculations
const donutRadius = 100
const donutCircumference = 2 * Math.PI * donutRadius // ~628.318

const donutSlices = computed(() => {
  const list = props.summary?.by_account || []
  const total = props.summary?.total_amount || 0
  if (total <= 0 || list.length === 0) return []

  let accumPct = 0
  return list.map((item) => {
    const pct = (item.total / total) * 100
    const dashLength = (pct / 100) * donutCircumference
    const strokeDasharray = `${dashLength} ${donutCircumference}`
    const strokeDashoffset = -((accumPct / 100) * donutCircumference)
    accumPct += pct

    return {
      ...item,
      pct: pct.toFixed(1),
      dasharray: strokeDasharray,
      dashoffset: strokeDashoffset,
    }
  })
})

// Line Chart Geometry & Calculations
const lineSvgWidth = 850
const lineSvgHeight = 250
const padding = { top: 25, right: 25, bottom: 40, left: 65 }
const innerWidth = lineSvgWidth - padding.left - padding.right
const innerHeight = lineSvgHeight - padding.top - padding.bottom

const dailySeries = computed(() => props.summary?.daily_series || [])

const maxLineVal = computed(() => {
  const arr = dailySeries.value.map(d => d.total)
  const max = Math.max(...(arr.length ? arr : [0]), 0)
  return max === 0 ? 1 : max * 1.15
})

const lineYTicks = computed(() => {
  const max = maxLineVal.value
  const count = 4
  const ticks = []
  for (let i = 0; i <= count; i++) {
    const value = (max / count) * i
    const y = padding.top + innerHeight - (i / count) * innerHeight
    ticks.push({
      value,
      y,
      label: value >= 1000000 ? `${(value / 1000000).toFixed(1)}M` : `${(value / 1000).toFixed(0)}k`
    })
  }
  return ticks
})

const linePath = computed(() => {
  const data = dailySeries.value
  if (!data || data.length === 0) return ''
  const max = maxLineVal.value
  const len = data.length

  const points = data.map((d, idx) => {
    const x = padding.left + (idx / Math.max(len - 1, 1)) * innerWidth
    const y = padding.top + innerHeight - (Math.max(d.total, 0) / max) * innerHeight
    return { x, y }
  })

  if (points.length === 1) return `M ${points[0].x} ${points[0].y}`

  let path = `M ${points[0].x} ${points[0].y}`
  for (let i = 0; i < points.length - 1; i++) {
    const curr = points[i]
    const next = points[i + 1]
    const cx = (curr.x + next.x) / 2
    path += ` C ${cx} ${curr.y}, ${cx} ${next.y}, ${next.x} ${next.y}`
  }
  return path
})

const linePoints = computed(() => {
  const data = dailySeries.value
  const max = maxLineVal.value
  const len = data.length

  return data.map((d, idx) => {
    const x = padding.left + (idx / Math.max(len - 1, 1)) * innerWidth
    const y = padding.top + innerHeight - (Math.max(d.total, 0) / max) * innerHeight
    return { x, y, item: d, idx }
  })
})
</script>

<template>
  <AppLayout>
    <template #header>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
            <DocumentTextIcon class="w-6 h-6 text-rose-600" />
            Rincian & Detail Jurnal Biaya
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">Detail transaksi pos pengeluaran/biaya (Kelompok 5-0000) yang tercatat dalam Buku Jurnal Akuntansi</p>
        </div>
        <div class="flex items-center gap-2">
          <button
            @click="showChartWidget = !showChartWidget"
            class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition"
          >
            <ChartPieIcon class="w-4 h-4 text-rose-600" />
            {{ showChartWidget ? 'Sembunyikan Grafik' : 'Tampilkan Grafik (Doughnut & Line)' }}
            <ChevronUpIcon v-if="showChartWidget" class="w-3.5 h-3.5" />
            <ChevronDownIcon v-else class="w-3.5 h-3.5" />
          </button>

          <button @click="printPdf" class="bg-rose-600 hover:bg-rose-700 text-white px-3.5 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
            <PrinterIcon class="w-4 h-4" /> Cetak PDF
          </button>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Filter Toolbar -->
      <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap gap-3 items-end">
          <!-- Search -->
          <div class="relative min-w-[200px] flex-1">
            <label class="block text-xs font-medium text-slate-700 mb-1">Cari Keterangan / No. Jurnal</label>
            <input 
              v-model="filters.search" 
              @keyup.enter="applyFilters" 
              type="text" 
              placeholder="Cari kata kunci..." 
              class="w-full pl-9 pr-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500"
            />
            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-7" />
          </div>

          <!-- Account Dropdown -->
          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Akun Biaya</label>
            <select v-model="filters.account_id" @change="applyFilters" class="border border-slate-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500">
              <option value="">Semua Akun Biaya (5-xxxx)</option>
              <option v-for="acc in expense_accounts" :key="acc.id" :value="acc.id">
                {{ acc.code }} - {{ acc.name }}
              </option>
            </select>
          </div>

          <!-- Status -->
          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Status Jurnal</label>
            <select v-model="filters.status" @change="applyFilters" class="border border-slate-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500">
              <option value="">Semua Status</option>
              <option value="posted">Posted</option>
              <option value="draft">Draft</option>
            </select>
          </div>

          <!-- Date From -->
          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Dari Tanggal</label>
            <input v-model="filters.date_from" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500" />
          </div>

          <!-- Date To -->
          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Sampai Tanggal</label>
            <input v-model="filters.date_to" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500" />
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-2">
            <button @click="applyFilters" class="bg-slate-700 hover:bg-slate-800 text-white px-4 py-2 rounded-lg text-xs font-medium flex items-center gap-1.5 shadow-sm">
              <FunnelIcon class="w-4 h-4" /> Filter
            </button>
            <button @click="resetFilters" class="border border-slate-300 hover:bg-slate-100 text-slate-600 px-3 py-2 rounded-lg text-xs" title="Reset Filter">
              <ArrowPathIcon class="w-4 h-4" />
            </button>
          </div>
        </div>

        <!-- Active Filter Indicator Badge -->
        <div v-if="filters.account_id" class="pt-2 border-t border-slate-100 flex items-center gap-2">
          <span class="text-xs text-slate-500">Akun Terpilih:</span>
          <span class="bg-rose-100 text-rose-800 px-2.5 py-1 rounded-full text-xs font-bold flex items-center gap-1.5 border border-rose-300">
            📌 {{ (expense_accounts || []).find(a => a.id == filters.account_id)?.code }} - {{ (expense_accounts || []).find(a => a.id == filters.account_id)?.name }}
            <button @click="selectAccount('')" class="hover:text-rose-950 font-bold ml-1">✕</button>
          </span>
        </div>
      </div>

      <!-- DOUGHNUT CHART & LINE CHART ANALYTICS WIDGET -->
      <div v-if="showChartWidget" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-5">
        <!-- Widget Header & Mode Switcher -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
          <div>
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
              <ChartPieIcon class="w-5 h-5 text-rose-600" />
              Grafik Analytics Pengeluaran Biaya Jurnal
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">Visualisasi komposisi akun biaya (Doughnut) dan tren harian (Line Chart)</p>
          </div>

          <div class="flex bg-slate-100 p-1 rounded-xl">
            <button
              @click="activeChartTab = 'doughnut'"
              :class="[
                'px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5',
                activeChartTab === 'doughnut' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              <ChartPieIcon class="w-4 h-4 text-rose-500" /> Doughnut Chart (Per Akun)
            </button>
            <button
              @click="activeChartTab = 'line'"
              :class="[
                'px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5',
                activeChartTab === 'line' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              <ChartBarIcon class="w-4 h-4 text-blue-500" /> Line Chart (Tren Harian)
            </button>
          </div>
        </div>

        <!-- 1. DOUGHNUT CHART VIEW -->
        <div v-if="activeChartTab === 'doughnut'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
          <!-- Doughnut Interactive SVG Graphic -->
          <div class="lg:col-span-5 flex flex-col items-center justify-center relative py-2">
            <div class="relative w-64 h-64 flex items-center justify-center">
              <svg viewBox="0 0 280 280" class="w-full h-full transform -rotate-90">
                <!-- Background Circle Track -->
                <circle
                  cx="140"
                  cy="140"
                  r="100"
                  fill="none"
                  stroke="#F1F5F9"
                  stroke-width="32"
                />

                <!-- Doughnut Segments -->
                <circle
                  v-for="slice in donutSlices"
                  :key="slice.account_id"
                  cx="140"
                  cy="140"
                  r="100"
                  fill="none"
                  :stroke="slice.color"
                  stroke-width="32"
                  :stroke-dasharray="slice.dasharray"
                  :stroke-dashoffset="slice.dashoffset"
                  class="transition-all duration-300 cursor-pointer hover:stroke-width-[38px]"
                  :class="hoveredSlice?.account_id === slice.account_id || filters.account_id == slice.account_id ? 'opacity-100 stroke-width-[38px]' : 'opacity-90 hover:opacity-100'"
                  @mouseenter="hoveredSlice = slice"
                  @mouseleave="hoveredSlice = null"
                  @click="selectAccount(slice.account_id)"
                />
              </svg>

              <!-- Center Inner Text Card -->
              <div class="absolute inset-0 flex flex-col items-center justify-center text-center p-6 pointer-events-none">
                <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total Biaya</span>
                <span class="text-sm font-black text-slate-900 mt-0.5 leading-tight">
                  {{ formatCurrency(hoveredSlice ? hoveredSlice.total : summary?.total_amount) }}
                </span>
                <span v-if="hoveredSlice" class="text-[11px] font-bold text-rose-600 mt-1">
                  {{ hoveredSlice.pct }}% ({{ hoveredSlice.account_code }})
                </span>
                <span v-else class="text-[10px] text-slate-500 mt-0.5">
                  {{ summary?.by_account?.length || 0 }} Pos Akun
                </span>
              </div>
            </div>
          </div>

          <!-- Doughnut Legend & Percentage List -->
          <div class="lg:col-span-7 space-y-2">
            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Komposisi Pengeluaran Per Akun:</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-64 overflow-y-auto pr-1 custom-scrollbar">
              <div
                v-for="slice in donutSlices"
                :key="slice.account_id"
                @mouseenter="hoveredSlice = slice"
                @mouseleave="hoveredSlice = null"
                @click="selectAccount(slice.account_id)"
                :class="[
                  'p-2.5 rounded-xl border text-xs flex items-center justify-between cursor-pointer transition-all',
                  filters.account_id == slice.account_id
                    ? 'bg-rose-50 border-rose-400 shadow-xs ring-1 ring-rose-400'
                    : (hoveredSlice?.account_id === slice.account_id ? 'bg-slate-100 border-slate-300' : 'bg-slate-50/80 border-slate-200/80 hover:bg-slate-100')
                ]"
              >
                <div class="flex items-center gap-2 min-w-0 pr-2">
                  <span class="w-3 h-3 rounded-full flex-shrink-0" :style="{ backgroundColor: slice.color }"></span>
                  <div class="truncate">
                    <p class="font-bold text-slate-800 truncate" :title="slice.account_name">{{ slice.account_name }}</p>
                    <p class="text-[10px] text-slate-400 font-mono">{{ slice.account_code }} • {{ slice.count }} tx</p>
                  </div>
                </div>
                <div class="text-right flex-shrink-0">
                  <p class="font-bold text-slate-900">{{ formatCurrency(slice.total) }}</p>
                  <p class="text-[10px] font-bold" :style="{ color: slice.color }">{{ slice.pct }}%</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 2. LINE CHART VIEW -->
        <div v-else class="relative w-full overflow-x-auto custom-scrollbar">
          <div class="min-w-[650px] relative">
            <svg :viewBox="`0 0 ${lineSvgWidth} ${lineSvgHeight}`" class="w-full h-auto overflow-visible select-none">
              <defs>
                <linearGradient id="detailExpenseAreaGrad" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#E11D48" stop-opacity="0.25" />
                  <stop offset="100%" stop-color="#E11D48" stop-opacity="0.0" />
                </linearGradient>
              </defs>

              <!-- Grid Horizontal Lines -->
              <g class="grid-lines">
                <line
                  v-for="tick in lineYTicks"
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

              <!-- Y-Axis Labels -->
              <g class="y-axis-labels">
                <text
                  v-for="tick in lineYTicks"
                  :key="tick.y"
                  :x="padding.left - 10"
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
                  v-for="(pt, idx) in dailySeries"
                  :key="idx"
                  v-show="dailySeries.length <= 12 || idx % Math.ceil(dailySeries.length / 10) === 0 || idx === dailySeries.length - 1"
                  :x="padding.left + (idx / Math.max(dailySeries.length - 1, 1)) * innerWidth"
                  :y="lineSvgHeight - 10"
                  text-anchor="middle"
                  class="text-[11px] fill-slate-400 font-medium"
                >
                  {{ pt.label }}
                </text>
              </g>

              <!-- Fill Area under curve -->
              <path
                v-if="linePath"
                :d="`${linePath} L ${padding.left + innerWidth} ${padding.top + innerHeight} L ${padding.left} ${padding.top + innerHeight} Z`"
                fill="url(#detailExpenseAreaGrad)"
              />

              <!-- Smooth Stroke Line -->
              <path
                :d="linePath"
                fill="none"
                stroke="#E11D48"
                stroke-width="3"
                stroke-linecap="round"
                stroke-linejoin="round"
              />

              <!-- Interactive Points -->
              <g v-for="pt in linePoints" :key="pt.idx">
                <circle
                  :cx="pt.x"
                  :cy="pt.y"
                  r="4.5"
                  fill="#E11D48"
                  stroke="#FFFFFF"
                  stroke-width="2"
                  class="transition-all duration-150 hover:r-6 cursor-pointer"
                  @mouseenter="hoveredLinePoint = pt"
                  @mouseleave="hoveredLinePoint = null"
                />
              </g>
            </svg>

            <!-- Floating Hover Tooltip for Line Chart -->
            <div
              v-if="hoveredLinePoint"
              class="absolute z-20 pointer-events-none transform -translate-x-1/2 -translate-y-full mb-3 bg-slate-900 text-white rounded-xl px-3.5 py-2.5 shadow-2xl border border-slate-700 text-xs min-w-[150px]"
              :style="{ left: `${(hoveredLinePoint.x / lineSvgWidth) * 100}%`, top: `${(hoveredLinePoint.y / lineSvgHeight) * 100}%` }"
            >
              <p class="text-[10px] text-slate-400">🗓 {{ hoveredLinePoint.item.full_label }}</p>
              <p class="text-sm font-bold text-rose-400 mt-0.5">{{ formatCurrency(hoveredLinePoint.item.total) }}</p>
              <p class="text-[10px] text-slate-300 mt-0.5">{{ hoveredLinePoint.item.count }} Baris Jurnal Biaya</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Top Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-gradient-to-br from-rose-50 to-rose-100/60 rounded-xl border border-rose-200 p-4 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-rose-700 uppercase tracking-wide">Total Nominal Biaya Jurnal</p>
            <p class="text-2xl font-black text-rose-900 mt-1">{{ formatCurrency(summary?.total_amount || 0) }}</p>
            <p class="text-[11px] text-rose-600 mt-0.5">Total pengeluaran tercatat pada periode terpilih</p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-rose-600 text-white flex items-center justify-center shadow-md">
            <BanknotesIcon class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Jumlah Entri Jurnal Biaya</p>
            <p class="text-2xl font-black text-slate-800 mt-1">{{ summary?.count_entries || 0 }} Jurnal</p>
            <p class="text-[11px] text-slate-500 mt-0.5">{{ summary?.count_lines || 0 }} baris detail transaksi</p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
            <CalculatorIcon class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Variasi Akun Terpakai</p>
            <p class="text-2xl font-black text-purple-700 mt-1">{{ summary?.by_account?.length || 0 }} Akun</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Akun biaya yang memiliki transaksi</p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
            <DocumentTextIcon class="w-6 h-6" />
          </div>
        </div>
      </div>

      <!-- Breakdown by Expense Account Card Grid (Interactive & Clickable) -->
      <div v-if="summary?.by_account?.length > 0" class="bg-white rounded-xl border border-slate-200 p-4 space-y-3 shadow-sm">
        <div class="flex items-center justify-between">
          <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
            <span>Ringkasan Total Per Akun Biaya</span>
            <span class="text-[11px] text-slate-400 font-normal lowercase">(klik kartu untuk filter rincian)</span>
          </h3>
          <span v-if="filters.account_id" class="text-xs text-rose-600 font-bold cursor-pointer hover:underline" @click="selectAccount('')">
            Lihat Semua Akun
          </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
          <div 
            v-for="acc in summary.by_account" 
            :key="acc.account_code" 
            @click="selectAccount(acc.account_id)"
            :class="[
              'rounded-xl p-3.5 border transition-all cursor-pointer flex flex-col justify-between group relative overflow-hidden',
              filters.account_id == acc.account_id
                ? 'bg-rose-50/90 border-rose-500 shadow-md ring-2 ring-rose-500/30'
                : 'bg-slate-50/80 hover:bg-rose-50/40 border-slate-200/90 hover:border-rose-300 hover:shadow-md'
            ]"
          >
            <!-- Active Indicator Badge -->
            <div v-if="filters.account_id == acc.account_id" class="absolute top-2 right-2 bg-rose-600 text-white rounded-full p-0.5">
              <CheckIcon class="w-3.5 h-3.5" />
            </div>

            <div>
              <div class="flex items-center justify-between mb-1.5">
                <span :class="[
                  'font-mono text-[10px] font-bold px-2 py-0.5 rounded border inline-block',
                  filters.account_id == acc.account_id ? 'bg-rose-200 text-rose-900 border-rose-300' : 'bg-white text-slate-600 border-slate-200'
                ]">
                  {{ acc.account_code }}
                </span>
                <span class="text-[10px] font-bold" :style="{ color: acc.color }">
                  {{ acc.percentage }}%
                </span>
              </div>
              <p class="text-xs font-bold text-slate-800 line-clamp-1 group-hover:text-rose-700" :title="acc.account_name">
                {{ acc.account_name }}
              </p>
            </div>

            <div class="mt-3 pt-2 border-t border-slate-200/60 flex items-center justify-between">
              <span class="text-[10px] text-slate-500 font-medium group-hover:text-rose-600">
                🔍 {{ acc.count }} transaksi
              </span>
              <span class="text-xs font-black text-rose-700">{{ formatCurrency(acc.total) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Detailed Expense Journal Table -->
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
            <span>Daftar Transaksi Rincian Pengeluaran</span>
            <span class="text-slate-400 font-normal">({{ lines.total || 0 }} entri ditemukan)</span>
          </h3>
          <p class="text-[11px] text-slate-500">Klik baris transaksi untuk melihat detail lengkap</p>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead class="bg-slate-800 text-white font-semibold uppercase text-[10px]">
              <tr>
                <th class="px-4 py-3 text-left w-28">Tanggal</th>
                <th class="px-4 py-3 text-left w-32">No. Jurnal</th>
                <th class="px-4 py-3 text-left w-48">Akun Biaya (Kode & Nama)</th>
                <th class="px-4 py-3 text-left">Keterangan / Detail Transaksi</th>
                <th class="px-4 py-3 text-center w-28">Sumber</th>
                <th class="px-4 py-3 text-right w-36">Nominal Debit (Biaya)</th>
                <th class="px-4 py-3 text-center w-24">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <tr 
                v-for="line in lines.data" 
                :key="line.id" 
                @click="selectedLineModal = line"
                class="hover:bg-rose-50/50 cursor-pointer transition"
              >
                <td class="px-4 py-3 text-slate-600 font-medium whitespace-nowrap">
                  {{ formatDate(line.journal_entry?.entry_date) }}
                </td>
                <td class="px-4 py-3">
                  <span class="font-mono text-[11px] font-bold bg-slate-100 text-slate-700 px-2 py-1 rounded border border-slate-200">
                    {{ line.journal_entry?.reference_number }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <span class="font-mono text-slate-400 font-bold mr-1">{{ line.account?.code }}</span>
                  <span class="font-semibold text-slate-800">{{ line.account?.name }}</span>
                </td>
                <td class="px-4 py-3 text-slate-700 leading-relaxed">
                  <p class="font-medium text-slate-800">{{ line.description || line.journal_entry?.description || '-' }}</p>
                  <p v-if="line.journal_entry?.expense?.vendor_name" class="text-[11px] text-amber-800 font-semibold mt-1 inline-flex items-center gap-1 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                    🏢 Vendor: {{ line.journal_entry?.expense?.vendor_name }}
                  </p>
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                  <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded text-[10px] font-medium border border-blue-200">
                    {{ sourceLabel[line.journal_entry?.source_type] || line.journal_entry?.source_type || 'Jurnal' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right font-bold text-rose-700 text-sm whitespace-nowrap">
                  {{ formatCurrency(line.debit) }}
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                  <span :class="['text-[10px] px-2.5 py-0.5 rounded-full font-semibold', statusColor[line.journal_entry?.status]]">
                    {{ line.journal_entry?.status }}
                  </span>
                </td>
              </tr>

              <tr v-if="lines.data.length === 0">
                <td colspan="7" class="px-4 py-12 text-center text-slate-400">
                  <p class="text-sm font-medium">Tidak ada detail jurnal biaya pada filter ini.</p>
                  <p class="text-xs text-slate-400 mt-1">Coba ubah tanggal atau pilihan akun biaya pada filter di atas.</p>
                </td>
              </tr>
            </tbody>
            <tfoot class="bg-rose-50/80 border-t-2 border-rose-200">
              <tr>
                <td colspan="5" class="px-4 py-3 font-bold text-rose-900 text-right">TOTAL DEBIT BIAYA DI HALAMAN INI:</td>
                <td class="px-4 py-3 text-right font-bold text-rose-900 text-sm">
                  {{ formatCurrency(lines.data?.reduce((sum, l) => sum + Number(l.debit || 0), 0)) }}
                </td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="lines.links && lines.links.length > 3" class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
          <p class="text-xs text-slate-500">
            Menampilkan <span class="font-bold">{{ lines.from || 0 }}</span> - <span class="font-bold">{{ lines.to || 0 }}</span> dari <span class="font-bold">{{ lines.total || 0 }}</span> transaksi
          </p>
          <div class="flex gap-1">
            <Link 
              v-for="(link, i) in lines.links" 
              :key="i" 
              :href="link.url || '#'" 
              v-html="link.label" 
              :class="[
                'px-3 py-1 rounded text-xs transition', 
                link.active ? 'bg-rose-600 text-white font-bold' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100',
                !link.url ? 'opacity-40 cursor-not-allowed' : ''
              ]" 
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Detail Transaksi Jurnal -->
    <Teleport to="body">
      <div v-if="selectedLineModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="selectedLineModal = null"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6 space-y-4">
          <div class="flex items-center justify-between border-b pb-3">
            <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
              <InformationCircleIcon class="w-5 h-5 text-rose-600" />
              Detail Transaksi Pengeluaran
            </h3>
            <button @click="selectedLineModal = null" class="text-slate-400 hover:text-slate-600 font-bold text-base">✕</button>
          </div>

          <div class="space-y-3 text-xs">
            <div class="bg-rose-50 p-3 rounded-xl border border-rose-200 flex justify-between items-center">
              <div>
                <p class="text-[11px] text-rose-700 font-medium">Nominal Pengeluaran</p>
                <p class="text-xl font-black text-rose-900">{{ formatCurrency(selectedLineModal.debit) }}</p>
              </div>
              <span :class="['px-3 py-1 rounded-full font-bold text-xs', statusColor[selectedLineModal.journal_entry?.status]]">
                {{ selectedLineModal.journal_entry?.status }}
              </span>
            </div>

            <!-- Vendor / Supplier Highlight Card -->
            <div v-if="selectedLineModal.journal_entry?.expense?.vendor_name" class="bg-amber-50/90 p-3 rounded-xl border border-amber-200 flex justify-between items-center">
              <div>
                <span class="text-amber-800 block text-[10px] font-bold uppercase tracking-wider">🏢 Vendor / Supplier / PBF</span>
                <span class="font-black text-amber-950 text-sm mt-0.5 block">{{ selectedLineModal.journal_entry?.expense?.vendor_name }}</span>
              </div>
              <span class="text-[10px] bg-amber-200/80 text-amber-900 px-2.5 py-1 rounded-full font-bold border border-amber-300">
                Penyedia/Supplier
              </span>
            </div>

            <div class="grid grid-cols-2 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
              <div>
                <span class="text-slate-400 block text-[10px] uppercase font-semibold">No. Jurnal</span>
                <span class="font-mono font-bold text-slate-800">{{ selectedLineModal.journal_entry?.reference_number }}</span>
              </div>
              <div>
                <span class="text-slate-400 block text-[10px] uppercase font-semibold">Tanggal</span>
                <span class="font-medium text-slate-800">{{ formatDate(selectedLineModal.journal_entry?.entry_date) }}</span>
              </div>
              <div>
                <span class="text-slate-400 block text-[10px] uppercase font-semibold">Akun Biaya</span>
                <span class="font-semibold text-rose-700">{{ selectedLineModal.account?.code }} - {{ selectedLineModal.account?.name }}</span>
              </div>
              <div>
                <span class="text-slate-400 block text-[10px] uppercase font-semibold">Sumber Transaksi</span>
                <span class="font-medium text-blue-700">{{ sourceLabel[selectedLineModal.journal_entry?.source_type] || selectedLineModal.journal_entry?.source_type }}</span>
              </div>
            </div>

            <div class="bg-white p-3 rounded-xl border border-slate-200 space-y-1">
              <span class="text-slate-400 block text-[10px] uppercase font-semibold">Keterangan / Deskripsi Transaksi</span>
              <p class="text-slate-800 leading-relaxed font-medium">
                {{ selectedLineModal.description || selectedLineModal.journal_entry?.description || '-' }}
              </p>
            </div>
          </div>

          <div class="pt-2">
            <button @click="selectedLineModal = null" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-2.5 rounded-xl text-xs">
              Tutup Detail
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
