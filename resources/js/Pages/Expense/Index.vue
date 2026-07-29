<script setup>
import { ref, reactive, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon,
  FunnelIcon,
  ArrowPathIcon,
  BookOpenIcon,
  PencilSquareIcon,
  LockClosedIcon,
  ChartBarIcon,
  ChevronDownIcon,
  ChevronUpIcon,
  BanknotesIcon,
  ArrowTrendingDownIcon,
  TagIcon
} from '@heroicons/vue/24/outline'

const props = defineProps({
  expenses: Object,
  filters: Object,
  accounts: Array,
  chart: Object,
})

const showModal = ref(false)
const showChartWidget = ref(true)
const chartTab = ref('line') // 'line' or 'category'
const editingId = ref(null)
const isEditingPosted = ref(false)
const filters = reactive({ ...props.filters })
const hoveredChartPoint = ref(null)

const form = useForm({
  transaction_date: new Date().toISOString().slice(0, 10),
  expense_category: 'operational',
  vendor_name: '',
  description: '',
  amount: '',
  payment_method: 'cash',
  receipt_number: '',
  chart_of_account_id: '',
  password: '',
})

const formatCurrency = (val) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0)

const formatDate = (d) =>
  d ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'

const categoryLabel = {
  medicine: 'Obat-obatan', bmhp: 'BMHP / Medis', operational: 'Operasional',
  maintenance: 'Maintenance Alkes', salary: 'Gaji & HR', other: 'Lain-lain'
}

const statusColor = {
  draft: 'bg-slate-100 text-slate-600',
  posted: 'bg-emerald-100 text-emerald-700',
  void: 'bg-red-100 text-red-700',
}

const applyFilters = () => router.get('/expense', filters, { preserveState: true, replace: true })
const resetFilters = () => {
  Object.assign(filters, { search: '', category: '', status: '', date_from: '', date_to: '' })
  applyFilters()
}

const openCreateModal = () => {
  editingId.value = null
  isEditingPosted.value = false
  form.reset()
  form.transaction_date = new Date().toISOString().slice(0, 10)
  form.expense_category = 'operational'
  form.payment_method = 'cash'
  showModal.value = true
}

const editExpense = (exp) => {
  editingId.value = exp.id
  isEditingPosted.value = exp.status === 'posted'
  form.clearErrors()
  form.transaction_date = exp.transaction_date ? new Date(exp.transaction_date).toISOString().slice(0, 10) : new Date().toISOString().slice(0, 10)
  form.expense_category = exp.expense_category || 'operational'
  form.vendor_name = exp.vendor_name || ''
  form.description = exp.description || ''
  form.amount = exp.amount || 0
  form.payment_method = exp.payment_method || 'cash'
  form.receipt_number = exp.receipt_number || ''
  form.chart_of_account_id = exp.chart_of_account_id || ''
  form.password = ''
  showModal.value = true
}

const submitExpense = () => {
  if (editingId.value) {
    form.put(`/expense/${editingId.value}`, {
      onSuccess: () => {
        showModal.value = false
        form.reset()
        editingId.value = null
      }
    })
  } else {
    form.post('/expense', {
      onSuccess: () => {
        showModal.value = false
        form.reset()
      }
    })
  }
}

const postExpense = (id) => {
  if (confirm('Post pengeluaran ini? Jurnal akuntansi akan ter-generate.')) {
    router.post(`/expense/${id}/post`, {}, { preserveScroll: true })
  }
}

const showDeleteModal = ref(false)
const itemToDelete = ref(null)
const deleteConfirmText = ref('')

const openDeleteModal = (exp) => {
  itemToDelete.value = exp
  deleteConfirmText.value = ''
  showDeleteModal.value = true
}

const confirmDeleteExpense = () => {
  if (deleteConfirmText.value.trim() !== 'DELETE') return
  if (!itemToDelete.value) return

  router.delete(`/expense/${itemToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      itemToDelete.value = null
      deleteConfirmText.value = ''
    }
  })
}

// Chart Calculations
const chartWidth = 850
const chartHeight = 260
const padding = { top: 25, right: 25, bottom: 40, left: 65 }
const innerWidth = chartWidth - padding.left - padding.right
const innerHeight = chartHeight - padding.top - padding.bottom

const dailySeries = computed(() => props.chart?.daily || [])

const maxChartVal = computed(() => {
  const arr = dailySeries.value.map(d => d.total)
  const max = Math.max(...(arr.length ? arr : [0]), 0)
  return max === 0 ? 1 : max * 1.15
})

const yTicks = computed(() => {
  const max = maxChartVal.value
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
  const max = maxChartVal.value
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

const chartPoints = computed(() => {
  const data = dailySeries.value
  const max = maxChartVal.value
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
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight">Manajemen Pengeluaran & Biaya</h1>
          <p class="text-xs text-slate-500 mt-0.5">Catat, kelola, dan analisis grafik tren pengeluaran operasional klinik</p>
        </div>
        <div class="flex items-center gap-2">
          <button
            @click="showChartWidget = !showChartWidget"
            class="bg-slate-100 text-slate-700 hover:bg-slate-200 px-3 py-1.5 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-all"
          >
            <ChartBarIcon class="w-4 h-4 text-rose-600" />
            {{ showChartWidget ? 'Sembunyikan Grafik' : 'Tampilkan Grafik Pengeluaran' }}
            <ChevronUpIcon v-if="showChartWidget" class="w-3.5 h-3.5" />
            <ChevronDownIcon v-else class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </template>

    <div class="space-y-5">
      <!-- EXPENSE ANALYTICS CHART WIDGET -->
      <div v-if="showChartWidget" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-5">
        <!-- Summary KPI Cards Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
              <ArrowTrendingDownIcon class="w-5 h-5" />
            </div>
            <div>
              <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total Pengeluaran (Posted)</p>
              <h3 class="text-lg font-bold text-slate-800 mt-0.5">{{ formatCurrency(chart.summary?.total_posted) }}</h3>
              <p class="text-[10px] text-rose-600 font-medium">{{ chart.summary?.total_count }} Transaksi ter-post</p>
            </div>
          </div>

          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
              <BanknotesIcon class="w-5 h-5" />
            </div>
            <div>
              <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Draft / Belum Post</p>
              <h3 class="text-lg font-bold text-slate-800 mt-0.5">{{ formatCurrency(chart.summary?.total_draft) }}</h3>
              <p class="text-[10px] text-amber-600 font-medium">Perlu review & posting</p>
            </div>
          </div>

          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
              <ChartBarIcon class="w-5 h-5" />
            </div>
            <div>
              <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Rata-Rata / Transaksi</p>
              <h3 class="text-lg font-bold text-slate-800 mt-0.5">{{ formatCurrency(chart.summary?.avg_per_trans) }}</h3>
              <p class="text-[10px] text-blue-600 font-medium">Nilai rata-rata nota biaya</p>
            </div>
          </div>

          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center flex-shrink-0">
              <TagIcon class="w-5 h-5" />
            </div>
            <div class="min-w-0">
              <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Pengeluaran Terbesar</p>
              <h3 class="text-sm font-bold text-slate-800 truncate mt-0.5">{{ chart.summary?.highest_category?.label || '-' }}</h3>
              <p class="text-[10px] text-purple-600 font-medium truncate">{{ formatCurrency(chart.summary?.highest_category?.total) }} ({{ chart.summary?.highest_category?.percentage }}%)</p>
            </div>
          </div>
        </div>

        <!-- Chart Section Header & View Tabs -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
          <div class="flex items-center gap-2">
            <h3 class="font-bold text-slate-800 text-sm">Grafik Analytics Biaya</h3>
            <span class="text-xs bg-rose-100 text-rose-700 px-2.5 py-0.5 rounded-full font-semibold">
              📅 Periode: {{ chart.summary?.period_label }}
            </span>
          </div>

          <div class="flex bg-slate-100 p-1 rounded-xl">
            <button
              @click="chartTab = 'line'"
              :class="[
                'px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all',
                chartTab === 'line' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              📉 Line Chart Tren Harian
            </button>
            <button
              @click="chartTab = 'category'"
              :class="[
                'px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all',
                chartTab === 'category' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              📊 Distribusi Per Kategori
            </button>
          </div>
        </div>

        <!-- TAB 1: SVG LINE CHART TREN PENGELUARAN -->
        <div v-if="chartTab === 'line'" class="relative w-full overflow-x-auto custom-scrollbar">
          <div class="min-w-[650px] relative">
            <svg :viewBox="`0 0 ${chartWidth} ${chartHeight}`" class="w-full h-auto overflow-visible select-none">
              <defs>
                <linearGradient id="expenseAreaGrad" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#F43F5E" stop-opacity="0.25" />
                  <stop offset="100%" stop-color="#F43F5E" stop-opacity="0.0" />
                </linearGradient>
              </defs>

              <!-- Grid Horizontal Lines -->
              <g class="grid-lines">
                <line
                  v-for="tick in yTicks"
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
                  v-for="tick in yTicks"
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
                  :y="chartHeight - 10"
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
                fill="url(#expenseAreaGrad)"
              />

              <!-- Smooth Stroke Line -->
              <path
                :d="linePath"
                fill="none"
                stroke="#F43F5E"
                stroke-width="3"
                stroke-linecap="round"
                stroke-linejoin="round"
              />

              <!-- Interactive Points -->
              <g v-for="pt in chartPoints" :key="pt.idx">
                <circle
                  :cx="pt.x"
                  :cy="pt.y"
                  r="4.5"
                  fill="#F43F5E"
                  stroke="#FFFFFF"
                  stroke-width="2"
                  class="transition-all duration-150 hover:r-6 cursor-pointer"
                  @mouseenter="hoveredChartPoint = pt"
                  @mouseleave="hoveredChartPoint = null"
                />
              </g>
            </svg>

            <!-- Floating Hover Tooltip -->
            <div
              v-if="hoveredChartPoint"
              class="absolute z-20 pointer-events-none transform -translate-x-1/2 -translate-y-full mb-3 bg-slate-900 text-white rounded-xl px-3.5 py-2.5 shadow-2xl border border-slate-700 text-xs min-w-[150px]"
              :style="{ left: `${(hoveredChartPoint.x / chartWidth) * 100}%`, top: `${(hoveredChartPoint.y / chartHeight) * 100}%` }"
            >
              <p class="text-[10px] text-slate-400">🗓 {{ hoveredChartPoint.item.full_label }}</p>
              <p class="text-sm font-bold text-rose-400 mt-0.5">{{ formatCurrency(hoveredChartPoint.item.total) }}</p>
              <p class="text-[10px] text-slate-300 mt-0.5">{{ hoveredChartPoint.item.count }} Transaksi Pengeluaran</p>
            </div>
          </div>
        </div>

        <!-- TAB 2: CATEGORY DISTRIBUTION BAR BREAKDOWN -->
        <div v-else class="space-y-3">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="cat in chart.category"
              :key="cat.category"
              class="bg-slate-50 rounded-xl p-3.5 border border-slate-200/80 space-y-2 hover:border-slate-300 transition-colors"
            >
              <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-2 font-bold text-slate-800">
                  <span class="w-3 h-3 rounded-full flex-shrink-0" :style="{ backgroundColor: cat.color }"></span>
                  <span>{{ cat.label }}</span>
                </div>
                <span class="font-bold text-slate-900">{{ formatCurrency(cat.total) }}</span>
              </div>

              <!-- Progress Bar -->
              <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                <div
                  class="h-2.5 rounded-full transition-all duration-500"
                  :style="{ width: `${cat.percentage}%`, backgroundColor: cat.color }"
                ></div>
              </div>

              <div class="flex items-center justify-between text-[11px] text-slate-500 font-medium">
                <span>{{ cat.count }} Transaksi</span>
                <span class="font-bold" :style="{ color: cat.color }">{{ cat.percentage }}% Kontribusi</span>
              </div>
            </div>
          </div>

          <div v-if="!chart.category || chart.category.length === 0" class="text-center py-6 text-slate-400 italic text-xs">
            Belum ada transaksi pengeluaran ter-post pada periode ini.
          </div>
        </div>
      </div>

      <!-- Toolbar & Filter Bar -->
      <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="flex flex-wrap gap-3 items-end">
          <input v-model="filters.search" @keyup.enter="applyFilters" type="text" placeholder="Cari keterangan..." class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-48 focus:ring-2 focus:ring-emerald-500" />
          <select v-model="filters.category" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Kategori</option>
            <option v-for="(label, val) in categoryLabel" :key="val" :value="val">{{ label }}</option>
          </select>
          <select v-model="filters.status" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="draft">Draft</option>
            <option value="posted">Posted</option>
          </select>
          <input v-model="filters.date_from" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm" />
          <input v-model="filters.date_to" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm" />
          <button @click="applyFilters" class="bg-slate-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-1.5">
            <FunnelIcon class="w-4 h-4" /> Filter
          </button>
          <button @click="resetFilters" class="border border-slate-300 text-slate-600 px-3 py-2 rounded-lg text-sm">
            <ArrowPathIcon class="w-4 h-4" />
          </button>
          <div class="ml-auto flex items-center gap-2">
            <Link href="/expense/guide" class="border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-700 px-3.5 py-2 rounded-lg text-sm font-medium flex items-center gap-1.5 transition">
              <BookOpenIcon class="w-4 h-4 text-emerald-600" /> Penjelasan Biaya
            </Link>
            <button @click="openCreateModal" class="bg-rose-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-2 hover:bg-rose-700">
              <PlusIcon class="w-4 h-4" /> Catat Pengeluaran
            </button>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200">
              <tr>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">No. Ref</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Tanggal</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Keterangan</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Kategori</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Jumlah</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Status</th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="expenses.data.length === 0">
                <td colspan="7" class="text-center py-12 text-slate-400">Belum ada data pengeluaran.</td>
              </tr>
              <tr v-for="exp in expenses.data" :key="exp.id" class="hover:bg-slate-50">
                <td class="px-4 py-3"><span class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ exp.reference_number }}</span></td>
                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ formatDate(exp.transaction_date) }}</td>
                <td class="px-4 py-3">
                  <p class="font-medium text-slate-800 truncate max-w-xs">{{ exp.description }}</p>
                  <p class="text-xs text-slate-400">{{ exp.vendor_name }}</p>
                </td>
                <td class="px-4 py-3">
                  <span class="text-xs bg-rose-50 text-rose-700 px-2 py-0.5 rounded-full font-medium border border-rose-200">{{ categoryLabel[exp.expense_category] || exp.expense_category }}</span>
                </td>
                <td class="px-4 py-3 text-right font-bold text-slate-800">{{ formatCurrency(exp.amount) }}</td>
                <td class="px-4 py-3">
                  <span :class="['text-xs px-2.5 py-0.5 rounded-full font-semibold', statusColor[exp.status]]">{{ exp.status }}</span>
                </td>
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-2">
                    <button v-if="exp.status === 'draft'" @click="postExpense(exp.id)" class="text-xs bg-emerald-600 text-white px-2.5 py-1 rounded-lg hover:bg-emerald-700 font-medium">Post</button>
                    <button @click="editExpense(exp)" :class="['text-xs px-2.5 py-1 rounded-lg border font-medium flex items-center gap-1 transition', exp.status === 'posted' ? 'bg-amber-50 text-amber-700 border-amber-300 hover:bg-amber-100' : 'bg-slate-50 text-slate-700 border-slate-300 hover:bg-slate-100']">
                      <PencilSquareIcon class="w-3.5 h-3.5" /> {{ exp.status === 'posted' ? 'Edit (Verifikasi)' : 'Edit' }}
                    </button>
                    <button @click="openDeleteModal(exp)" class="text-xs text-red-600 hover:text-red-800 font-medium px-2 py-1 rounded-lg hover:bg-red-50">Hapus</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Form (Create / Edit) -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
          <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
              <PencilSquareIcon v-if="editingId" class="w-5 h-5 text-amber-600" />
              {{ editingId ? (isEditingPosted ? 'Edit Pengeluaran (Verifikasi Security)' : 'Edit Pengeluaran') : 'Catat Pengeluaran Baru' }}
            </h2>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-base">&times;</button>
          </div>

          <form @submit.prevent="submitExpense" class="p-6 space-y-4">
            <!-- Password Verification Banner if Posted -->
            <div v-if="editingId && isEditingPosted" class="p-3 bg-amber-50 border border-amber-300 rounded-xl space-y-2 shadow-sm">
              <div class="flex items-center gap-1.5 text-amber-900 font-bold text-xs">
                <LockClosedIcon class="w-4 h-4 text-amber-600" />
                Otentikasi Password (Pengeluaran Sudah Post)
              </div>
              <p class="text-[11px] text-amber-800 leading-snug">
                Pengeluaran ini sudah ter-post di Jurnal Akuntansi. Masukkan <strong>password akun Anda</strong> untuk memverifikasi dan memperbarui data & jurnal.
              </p>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Password Akun Anda *</label>
                <input v-model="form.password" type="password" required placeholder="Masukkan password akun Anda..." class="w-full border border-amber-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 bg-white" />
                <p v-if="form.errors.password" class="text-red-600 font-bold text-xs mt-1">{{ form.errors.password }}</p>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal *</label>
                <input v-model="form.transaction_date" type="date" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                <select v-model="form.expense_category" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                  <option v-for="(label, val) in categoryLabel" :key="val" :value="val">{{ label }}</option>
                </select>
              </div>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Nama Vendor/Supplier</label>
              <input v-model="form.vendor_name" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan *</label>
              <textarea v-model="form.description" required rows="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
              <p v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</p>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jumlah (Rp) *</label>
                <input v-model="form.amount" type="number" required min="100" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
                <p v-if="form.errors.amount" class="text-red-500 text-xs mt-1">{{ form.errors.amount }}</p>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Metode Bayar *</label>
                <select v-model="form.payment_method" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                  <option value="cash">Tunai</option>
                  <option value="transfer">Transfer</option>
                  <option value="petty_cash">Kas Kecil</option>
                </select>
              </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">No. Nota/Faktur</label>
                <input v-model="form.receipt_number" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Akun CoA (opsional)</label>
                <select v-model="form.chart_of_account_id" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                  <option value="">-- Otomatis --</option>
                  <option v-for="acc in accounts" :key="acc.id" :value="acc.id">{{ acc.code }} - {{ acc.name }}</option>
                </select>
              </div>
            </div>
            <div class="flex gap-3 pt-2">
              <button type="button" @click="showModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl text-sm font-medium">Batal</button>
              <button type="submit" :disabled="form.processing" :class="['flex-1 text-white px-4 py-2.5 rounded-xl text-sm font-bold shadow-sm transition disabled:opacity-60', editingId ? 'bg-amber-600 hover:bg-amber-700' : 'bg-rose-600 hover:bg-rose-700']">
                {{ form.processing ? 'Menyimpan...' : (editingId ? 'Update Pengeluaran' : 'Simpan Pengeluaran') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Delete Confirmation Modal -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showDeleteModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
          <div class="p-6 space-y-4">
            <div class="flex items-center gap-3 text-red-600">
              <div class="w-10 h-10 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
              </div>
              <div>
                <h3 class="text-base font-bold text-slate-800">Konfirmasi Hapus Pengeluaran</h3>
                <p class="text-xs text-slate-500">Tindakan ini tidak dapat dibatalkan.</p>
              </div>
            </div>

            <div v-if="itemToDelete" class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs space-y-1 text-slate-700">
              <p><span class="text-slate-400">No. Referensi:</span> <strong>{{ itemToDelete.reference_number }}</strong></p>
              <p><span class="text-slate-400">Vendor/Keterangan:</span> {{ itemToDelete.vendor_name ? `${itemToDelete.vendor_name} - ${itemToDelete.description}` : itemToDelete.description }}</p>
              <p><span class="text-slate-400">Jumlah Biaya:</span> <strong class="text-red-600">{{ formatCurrency(itemToDelete.amount) }}</strong></p>
              <p v-if="itemToDelete.status === 'posted'" class="text-[11px] text-amber-700 font-semibold mt-1">⚠️ Pengeluaran ini sudah ter-post. Menghapusnya juga akan menghapus jurnal akuntansi terkait.</p>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-slate-700">
                Ketik <span class="bg-red-100 text-red-700 px-1.5 py-0.5 rounded font-mono font-bold">DELETE</span> untuk mengonfirmasi:
              </label>
              <input
                v-model="deleteConfirmText"
                type="text"
                placeholder="Ketik DELETE di sini"
                class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500 uppercase font-mono tracking-wider"
                @keyup.enter="confirmDeleteExpense"
              />
            </div>

            <div class="flex gap-3 pt-2">
              <button
                type="button"
                @click="showDeleteModal = false"
                class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-50 transition"
              >
                Batal
              </button>
              <button
                type="button"
                @click="confirmDeleteExpense"
                :disabled="deleteConfirmText.trim() !== 'DELETE'"
                class="flex-1 bg-red-600 hover:bg-red-700 disabled:opacity-40 text-white px-4 py-2.5 rounded-xl text-sm font-bold shadow-sm transition"
              >
                Hapus Permanen
              </button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
