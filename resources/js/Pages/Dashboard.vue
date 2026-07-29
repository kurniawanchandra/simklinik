<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link, router } from '@inertiajs/vue3'
import {
  BanknotesIcon, ArrowTrendingDownIcon, UserGroupIcon,
  ClockIcon, ArrowUpIcon, ArrowDownIcon,
  CalendarDaysIcon
} from '@heroicons/vue/24/outline'

const props = defineProps({
  stats: Object,
  daily_chart: Array,
  month_options: Array,
  recent_revenues: Array,
  recent_expenses: Array,
})

const showRevenueLine = ref(true)
const showExpenseLine = ref(true)
const showNetIncomeLine = ref(true)

const selectedDayIndex = ref(null)

const selectedMonthYear = ref(`${props.stats.selected_year}-${props.stats.selected_month}`)

const handleMonthChange = () => {
  const [year, month] = selectedMonthYear.value.split('-')
  router.get('/dashboard', { month, year }, { preserveState: true, preserveScroll: true })
}

const formatCurrency = (val) => {
  if (!val && val !== 0) return 'Rp 0'
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)
}

const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'

const statCards = computed(() => [
  {
    title: 'Pendapatan Bulan Ini',
    value: formatCurrency(props.stats.revenue_this_month),
    icon: BanknotesIcon,
    color: 'emerald',
    sub: `${props.stats.unposted_revenues} transaksi belum di-post`,
  },
  {
    title: 'Pengeluaran Bulan Ini',
    value: formatCurrency(props.stats.expense_this_month),
    icon: ArrowTrendingDownIcon,
    color: 'rose',
    sub: 'Total biaya operasional',
  },
  {
    title: 'Laba Bersih Bulan Ini',
    value: formatCurrency(props.stats.net_income_this_month),
    icon: props.stats.net_income_this_month >= 0 ? ArrowUpIcon : ArrowDownIcon,
    color: props.stats.net_income_this_month >= 0 ? 'blue' : 'orange',
    sub: props.stats.net_income_this_month >= 0 ? 'Surplus' : 'Defisit',
  },
  {
    title: 'Total Karyawan Aktif',
    value: props.stats.total_employees,
    icon: UserGroupIcon,
    color: 'violet',
    sub: 'Karyawan aktif',
  },
  {
    title: 'Pengajuan Kas Kecil',
    value: props.stats.pending_petty_cash,
    icon: ClockIcon,
    color: 'amber',
    sub: 'Menunggu persetujuan',
  },
])

const colorMap = {
  emerald: { bg: 'bg-emerald-50', icon: 'bg-emerald-500', text: 'text-emerald-600', value: 'text-emerald-700' },
  rose: { bg: 'bg-rose-50', icon: 'bg-rose-500', text: 'text-rose-600', value: 'text-rose-700' },
  blue: { bg: 'bg-blue-50', icon: 'bg-blue-500', text: 'text-blue-600', value: 'text-blue-700' },
  orange: { bg: 'bg-orange-50', icon: 'bg-orange-500', text: 'text-orange-600', value: 'text-orange-700' },
  violet: { bg: 'bg-violet-50', icon: 'bg-violet-500', text: 'text-violet-600', value: 'text-violet-700' },
  amber: { bg: 'bg-amber-50', icon: 'bg-amber-500', text: 'text-amber-600', value: 'text-amber-700' },
}

const lineChart = computed(() => {
  const chartData = props.daily_chart || []
  if (!chartData.length) return { points: [], revenuePath: '', expensePath: '', netIncomePath: '', maxVal: 1 }

  const allVals = chartData.flatMap(d => [
    Number(d.revenue || 0),
    Number(d.expense || 0),
    Number(d.net_income || 0)
  ])
  const maxVal = Math.max(...allVals, 1) * 1.15
  const minVal = Math.min(...allVals, 0)

  const width = 800
  const height = 240
  const paddingX = 40
  const paddingY = 30
  const innerWidth = width - paddingX * 2
  const innerHeight = height - paddingY * 2

  const points = chartData.map((item, index) => {
    const x = paddingX + (index / Math.max(chartData.length - 1, 1)) * innerWidth
    const revenueY = height - paddingY - ((item.revenue - minVal) / (maxVal - minVal)) * innerHeight
    const expenseY = height - paddingY - ((item.expense - minVal) / (maxVal - minVal)) * innerHeight
    const netIncomeY = height - paddingY - ((item.net_income - minVal) / (maxVal - minVal)) * innerHeight

    return {
      index,
      day: item.day,
      dateLabel: item.date_label,
      date: item.date,
      revenue: item.revenue,
      expense: item.expense,
      netIncome: item.net_income,
      x,
      revenueY,
      expenseY,
      netIncomeY,
    }
  })

  const revenuePath = points.length ? 'M ' + points.map(p => `${p.x.toFixed(1)},${p.revenueY.toFixed(1)}`).join(' L ') : ''
  const expensePath = points.length ? 'M ' + points.map(p => `${p.x.toFixed(1)},${p.expenseY.toFixed(1)}`).join(' L ') : ''
  const netIncomePath = points.length ? 'M ' + points.map(p => `${p.x.toFixed(1)},${p.netIncomeY.toFixed(1)}`).join(' L ') : ''

  return { points, revenuePath, expensePath, netIncomePath, maxVal }
})

const activeDayData = computed(() => {
  const points = lineChart.value.points || []
  if (selectedDayIndex.value === null) return points[points.length - 1] || null
  return points[selectedDayIndex.value] || null
})
</script>

<template>
  <AppLayout>
    <template #header>
      <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-lg font-semibold text-slate-800">Dashboard Keuangan</h1>

        <!-- Month Filter Dropdown -->
        <div class="flex items-center gap-2">
          <CalendarDaysIcon class="w-4 h-4 text-slate-500" />
          <span class="text-xs text-slate-500 font-medium">Pilih Periode Bulan:</span>
          <select
            v-model="selectedMonthYear"
            @change="handleMonthChange"
            class="text-xs border-slate-300 rounded-lg shadow-sm focus:ring-emerald-500 focus:border-emerald-500 bg-white font-semibold text-slate-700 py-1.5 px-3"
          >
            <option
              v-for="opt in month_options"
              :key="`${opt.year}-${opt.month}`"
              :value="`${opt.year}-${opt.month}`"
            >
              {{ opt.label }}
            </option>
          </select>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Stat Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
        <div
          v-for="card in statCards"
          :key="card.title"
          :class="['rounded-2xl p-5 border border-slate-200 bg-white shadow-sm hover:shadow-md transition-shadow', colorMap[card.color].bg]"
        >
          <div class="flex items-start justify-between">
            <div>
              <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">{{ card.title }}</p>
              <p :class="['text-2xl font-bold mt-1', colorMap[card.color].value]">{{ card.value }}</p>
              <p class="text-xs text-slate-400 mt-1">{{ card.sub }}</p>
            </div>
            <div :class="['w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0', colorMap[card.color].icon]">
              <component :is="card.icon" class="w-5 h-5 text-white" />
            </div>
          </div>
        </div>
      </div>

      <!-- Main Daily Chart & Recent Section -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- SVG Daily Line Chart Component -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
          <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div>
              <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-slate-800">Line Chart: Transaksi Harian (Per Tanggal)</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 uppercase">
                  {{ stats.selected_month_label }}
                </span>
              </div>
              <p class="text-xs text-slate-500 mt-0.5">Grafik pergerakan harian pendapatan dan pengeluaran klinik per tanggal</p>
            </div>

            <!-- Line Toggles -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <button
                @click="showRevenueLine = !showRevenueLine"
                :class="['px-3 py-1.5 rounded-xl border font-semibold transition-all flex items-center gap-1.5', showRevenueLine ? 'bg-emerald-500 text-white border-emerald-600 shadow-sm' : 'bg-slate-50 text-slate-400 border-slate-200']"
              >
                <span class="w-2.5 h-2.5 rounded-full bg-white"></span>
                Pendapatan Harian
              </button>

              <button
                @click="showExpenseLine = !showExpenseLine"
                :class="['px-3 py-1.5 rounded-xl border font-semibold transition-all flex items-center gap-1.5', showExpenseLine ? 'bg-rose-500 text-white border-rose-600 shadow-sm' : 'bg-slate-50 text-slate-400 border-slate-200']"
              >
                <span class="w-2.5 h-2.5 rounded-full bg-white"></span>
                Pengeluaran Harian
              </button>

              <button
                @click="showNetIncomeLine = !showNetIncomeLine"
                :class="['px-3 py-1.5 rounded-xl border font-semibold transition-all flex items-center gap-1.5', showNetIncomeLine ? 'bg-blue-600 text-white border-blue-700 shadow-sm' : 'bg-slate-50 text-slate-400 border-slate-200']"
              >
                <span class="w-2.5 h-2.5 rounded-full bg-white"></span>
                Laba Bersih Harian
              </button>
            </div>
          </div>

          <!-- SVG Canvas for Daily Line Chart -->
          <div class="relative w-full h-80 pt-4">
            <svg class="w-full h-full overflow-visible" viewBox="0 0 800 240" preserveAspectRatio="none">
              <!-- Horizontal Grid Lines -->
              <line x1="40" y1="30" x2="760" y2="30" stroke="#f1f5f9" stroke-width="1.5" stroke-dasharray="4 4" />
              <line x1="40" y1="85" x2="760" y2="85" stroke="#f1f5f9" stroke-width="1.5" stroke-dasharray="4 4" />
              <line x1="40" y1="140" x2="760" y2="140" stroke="#f1f5f9" stroke-width="1.5" stroke-dasharray="4 4" />
              <line x1="40" y1="210" x2="760" y2="210" stroke="#cbd5e1" stroke-width="1.5" />

              <!-- Daily Revenue Line (Emerald) -->
              <path
                v-if="showRevenueLine"
                :d="lineChart.revenuePath"
                fill="none"
                stroke="#10b981"
                stroke-width="3"
                stroke-linejoin="round"
                stroke-linecap="round"
              />

              <!-- Daily Expense Line (Rose) -->
              <path
                v-if="showExpenseLine"
                :d="lineChart.expensePath"
                fill="none"
                stroke="#f43f5e"
                stroke-width="3"
                stroke-linejoin="round"
                stroke-linecap="round"
              />

              <!-- Daily Net Income Line (Blue) -->
              <path
                v-if="showNetIncomeLine"
                :d="lineChart.netIncomePath"
                fill="none"
                stroke="#2563eb"
                stroke-width="2.5"
                stroke-dasharray="3 3"
                stroke-linejoin="round"
                stroke-linecap="round"
              />

              <!-- Daily Data Points (Circles) & Active Guideline -->
              <g v-for="pt in lineChart.points" :key="pt.day">
                <!-- Vertical Guide Line when selected or hovered -->
                <line
                  v-if="selectedDayIndex === pt.index"
                  :x1="pt.x"
                  y1="20"
                  :x2="pt.x"
                  y2="210"
                  stroke="#64748b"
                  stroke-width="1.5"
                  stroke-dasharray="3 3"
                />

                <!-- Revenue Circle -->
                <circle
                  v-if="showRevenueLine && pt.revenue > 0"
                  :cx="pt.x"
                  :cy="pt.revenueY"
                  :r="selectedDayIndex === pt.index ? '6' : '4'"
                  :class="['fill-emerald-500 stroke-white cursor-pointer transition-all hover:r-7', selectedDayIndex === pt.index ? 'ring-4 ring-emerald-200' : '']"
                  stroke-width="2"
                  @mouseenter="selectedDayIndex = pt.index"
                  @click="selectedDayIndex = pt.index"
                />

                <!-- Expense Circle -->
                <circle
                  v-if="showExpenseLine && pt.expense > 0"
                  :cx="pt.x"
                  :cy="pt.expenseY"
                  :r="selectedDayIndex === pt.index ? '6' : '4'"
                  :class="['fill-rose-500 stroke-white cursor-pointer transition-all hover:r-7', selectedDayIndex === pt.index ? 'ring-4 ring-rose-200' : '']"
                  stroke-width="2"
                  @mouseenter="selectedDayIndex = pt.index"
                  @click="selectedDayIndex = pt.index"
                />
              </g>
            </svg>

            <!-- X-Axis Date Tick Labels -->
            <div class="absolute bottom-0 left-0 right-0 flex justify-between px-4 transform translate-y-4 text-[10px] font-semibold text-slate-500">
              <span
                v-for="pt in lineChart.points.filter((_, idx) => idx % Math.ceil(lineChart.points.length / 8) === 0 || idx === lineChart.points.length - 1)"
                :key="pt.day"
                @mouseenter="selectedDayIndex = pt.index"
                :class="['cursor-pointer px-1.5 py-0.5 rounded transition-colors', selectedDayIndex === pt.index ? 'bg-slate-900 text-white font-bold' : 'hover:bg-slate-100']"
              >
                Tgl {{ pt.day }}
              </span>
            </div>
          </div>

          <!-- Active Day Interactive Detail Card -->
          <div v-if="activeDayData" class="mt-8 pt-4 border-t border-slate-100 bg-slate-50/80 rounded-xl p-4">
            <div class="flex items-center justify-between mb-2">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800"></span>
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                  Rincian Transaksi Harian: {{ activeDayData.dateLabel }} {{ stats.selected_year }}
                </h3>
              </div>
              <span class="text-[10px] text-slate-400 font-medium">Sorot titik pada grafik untuk melihat tanggal lain</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="bg-white border border-emerald-200 rounded-xl p-3 shadow-sm">
                <p class="text-[11px] font-bold text-emerald-600 uppercase tracking-wide">Pendapatan Tanggal {{ activeDayData.day }}</p>
                <p class="text-lg font-extrabold text-emerald-700 mt-0.5">{{ formatCurrency(activeDayData.revenue) }}</p>
              </div>

              <div class="bg-white border border-rose-200 rounded-xl p-3 shadow-sm">
                <p class="text-[11px] font-bold text-rose-600 uppercase tracking-wide">Pengeluaran Tanggal {{ activeDayData.day }}</p>
                <p class="text-lg font-extrabold text-rose-700 mt-0.5">{{ formatCurrency(activeDayData.expense) }}</p>
              </div>

              <div class="bg-white border border-blue-200 rounded-xl p-3 shadow-sm">
                <p class="text-[11px] font-bold text-blue-600 uppercase tracking-wide">Laba Bersih Tanggal {{ activeDayData.day }}</p>
                <p :class="['text-lg font-extrabold mt-0.5', activeDayData.netIncome >= 0 ? 'text-blue-700' : 'text-rose-700']">
                  {{ formatCurrency(activeDayData.netIncome) }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Transactions Panel -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-slate-700">Transaksi Terbaru</h2>
            <Link href="/revenue" class="text-xs text-emerald-600 hover:text-emerald-700">Lihat Semua</Link>
          </div>
          <div class="space-y-3">
            <div
              v-for="rev in recent_revenues"
              :key="rev.id"
              class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-50 transition-colors"
            >
              <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <BanknotesIcon class="w-4 h-4 text-emerald-600" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-slate-700 truncate">{{ rev.patient_name || rev.reference_number }}</p>
                <p class="text-xs text-slate-400">{{ formatDate(rev.transaction_date) }}</p>
              </div>
              <span class="text-xs font-semibold text-emerald-600 whitespace-nowrap">+{{ formatCurrency(rev.total_amount) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <Link href="/revenue" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-emerald-300 hover:shadow-md transition-all group">
          <BanknotesIcon class="w-7 h-7 text-emerald-500 mb-2" />
          <p class="text-sm font-medium text-slate-700 group-hover:text-emerald-700">Catat Pendapatan</p>
          <p class="text-xs text-slate-400 mt-0.5">Entry transaksi masuk</p>
        </Link>
        <Link href="/expense" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-rose-300 hover:shadow-md transition-all group">
          <ArrowTrendingDownIcon class="w-7 h-7 text-rose-500 mb-2" />
          <p class="text-sm font-medium text-slate-700 group-hover:text-rose-700">Catat Pengeluaran</p>
          <p class="text-xs text-slate-400 mt-0.5">Entry biaya operasional</p>
        </Link>
        <Link href="/petty-cash" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-amber-300 hover:shadow-md transition-all group">
          <ClockIcon class="w-7 h-7 text-amber-500 mb-2" />
          <p class="text-sm font-medium text-slate-700 group-hover:text-amber-700">Pengajuan Kas Kecil</p>
          <p class="text-xs text-slate-400 mt-0.5">{{ stats.pending_petty_cash }} pending</p>
        </Link>
        <Link href="/payroll" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-violet-300 hover:shadow-md transition-all group">
          <UserGroupIcon class="w-7 h-7 text-violet-500 mb-2" />
          <p class="text-sm font-medium text-slate-700 group-hover:text-violet-700">Payroll</p>
          <p class="text-xs text-slate-400 mt-0.5">Generate slip gaji</p>
        </Link>
      </div>
    </div>
  </AppLayout>
</template>
