<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { router } from '@inertiajs/vue3'
import { ref, reactive, computed, watch } from 'vue'
import { PrinterIcon, SparklesIcon, ChartBarIcon } from '@heroicons/vue/24/outline'
import { formatCurrency } from '@/Utils/formatters'

const props = defineProps({
  gross_revenue: Number,
  jasmed_doctor: Number,
  jasmed_nurse: Number,
  total_jasmed: Number,
  net_operational_revenue: Number,
  revenue_by_unit: Array,
  expenses: Array,
  total_expense: Number,
  shu: Number,
  period: Object,
})

const periodType = ref(props.period?.type || 'monthly')
const filterYear = ref(props.period?.year || new Date().getFullYear())
const filterMonth = ref(props.period?.month || (new Date().getMonth() + 1))

const monthOptions = [
  { val: 1, name: 'Januari' },
  { val: 2, name: 'Februari' },
  { val: 3, name: 'Maret' },
  { val: 4, name: 'April' },
  { val: 5, name: 'Mei' },
  { val: 6, name: 'Juni' },
  { val: 7, name: 'Juli' },
  { val: 8, name: 'Agustus' },
  { val: 9, name: 'September' },
  { val: 10, name: 'Oktober' },
  { val: 11, name: 'November' },
  { val: 12, name: 'Desember' },
]

const months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']

watch(() => props.period, (newPeriod) => {
  if (newPeriod) {
    periodType.value = newPeriod.type || 'monthly'
    filterYear.value = newPeriod.year
    if (newPeriod.month) {
      filterMonth.value = Number(newPeriod.month)
    }
  }
}, { deep: true, immediate: true })

// Interactive Allocation Percentages (%)
const alloc = reactive({
  dev: 40,     // Dana Cadangan & Pengembangan Klinik
  owner: 30,   // Jasa Pemilik / Yayasan
  mgmt: 15,    // Jasa Pengurus / Manajemen
  emp: 10,     // Dana Kesejahteraan Karyawan & Nakes
  social: 5,   // Dana Sosial & Edukasi
})

const shuBase = computed(() => Math.max(0, props.shu))

const allocValues = computed(() => {
  const base = shuBase.value
  return {
    dev: base * (alloc.dev / 100),
    owner: base * (alloc.owner / 100),
    mgmt: base * (alloc.mgmt / 100),
    emp: base * (alloc.emp / 100),
    social: base * (alloc.social / 100),
  }
})

const totalPct = computed(() => alloc.dev + alloc.owner + alloc.mgmt + alloc.emp + alloc.social)

const setPeriodType = (type) => {
  periodType.value = type
  applyFilter()
}

const applyFilter = () => {
  router.get('/accounting/reports/phu', {
    period_type: periodType.value,
    year: Number(filterYear.value),
    month: periodType.value === 'monthly' ? Number(filterMonth.value) : null
  }, { preserveScroll: true, preserveState: false })
}

const printPdf = () => {
  const params = new URLSearchParams({
    period_type: periodType.value,
    year: filterYear.value,
    ...(periodType.value === 'monthly' ? { month: filterMonth.value } : {}),
    alloc_dev: alloc.dev,
    alloc_owner: alloc.owner,
    alloc_mgmt: alloc.mgmt,
    alloc_emp: alloc.emp,
    alloc_social: alloc.social,
  })
  window.open(`/accounting/reports/phu/print?${params.toString()}`, '_blank')
}
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Laporan Perhitungan Hasil Usaha (PHU)</h1>
    </template>

    <div class="space-y-6">
      <!-- Period Filter Header -->
      <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
          <!-- Segmented Tab Controller: Bulanan vs Tahunan -->
          <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200">
            <button 
              @click="setPeriodType('monthly')" 
              :class="[
                'px-4 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5',
                periodType === 'monthly' ? 'bg-white text-teal-700 shadow-sm border border-slate-200/80' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              <span>📅</span> Laporan Bulanan
            </button>
            <button 
              @click="setPeriodType('yearly')" 
              :class="[
                'px-4 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5',
                periodType === 'yearly' ? 'bg-white text-teal-700 shadow-sm border border-slate-200/80' : 'text-slate-500 hover:text-slate-800'
              ]"
            >
              <span>📆</span> Laporan Tahunan
            </button>
          </div>

          <!-- Active Period Badge Indicator -->
          <div class="flex items-center gap-2 bg-teal-50 px-3 py-1.5 rounded-xl border border-teal-200">
            <span class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></span>
            <p class="text-xs font-bold text-teal-900">
              Periode Aktif: {{ period.type === 'yearly' ? 'Tahun ' + period.year + ' (1 Jan — 31 Des ' + period.year + ')' : months[period.month] + ' ' + period.year }}
            </p>
          </div>
        </div>

        <div class="flex flex-wrap gap-3 items-end">
          <div v-if="periodType === 'monthly'">
            <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Bulan</label>
            <select v-model="filterMonth" @change="applyFilter" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500 font-medium">
              <option v-for="m in monthOptions" :key="m.val" :value="m.val">{{ m.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Tahun</label>
            <input v-model="filterYear" @change="applyFilter" type="number" class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-28 focus:ring-2 focus:ring-teal-500 font-medium" />
          </div>
          <button @click="applyFilter" class="bg-slate-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-slate-800 font-medium transition-colors">
            🔄 Refresh Data
          </button>
          <button @click="printPdf" class="bg-teal-600 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-1.5 hover:bg-teal-700 font-bold shadow-sm shadow-teal-200 transition-colors ml-auto">
            <PrinterIcon class="w-4 h-4" /> Cetak PDF PHU ({{ periodType === 'yearly' ? 'Tahunan' : 'Bulanan' }})
          </button>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Pendapatan Bruto (A)</p>
          <p class="text-xl font-bold text-teal-600 mt-1">{{ formatCurrency(gross_revenue) }}</p>
          <p class="text-[11px] text-slate-400 mt-1">Total billing layanan klinik</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Potongan Jasmed (B)</p>
          <p class="text-xl font-bold text-amber-600 mt-1">{{ formatCurrency(total_jasmed) }}</p>
          <p class="text-[11px] text-slate-400 mt-1">Dokter: {{ formatCurrency(jasmed_doctor) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Pendapatan Netto (C)</p>
          <p class="text-xl font-bold text-blue-600 mt-1">{{ formatCurrency(net_operational_revenue) }}</p>
          <p class="text-[11px] text-slate-400 mt-1">Setelah dikurangi Jasmed</p>
        </div>
        <div :class="['rounded-xl border p-4 shadow-sm', shu >= 0 ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white border-emerald-600' : 'bg-rose-600 text-white border-rose-700']">
          <p class="text-xs font-semibold uppercase tracking-wider opacity-90">Sisa Hasil Usaha (SHU)</p>
          <p class="text-2xl font-black mt-1">{{ formatCurrency(shu) }}</p>
          <p class="text-[11px] opacity-80 mt-1">{{ shu >= 0 ? 'Surplus Operasional Bersih' : 'Defisit Operasional' }}</p>
        </div>
      </div>

      <!-- Main Detailed PHU Statement Table -->
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <ChartBarIcon class="w-5 h-5 text-teal-600" />
            <h2 class="font-bold text-slate-800 text-base">Rincian Perhitungan Hasil Usaha (PHU)</h2>
          </div>
          <span class="text-xs bg-teal-50 text-teal-700 px-3 py-1 rounded-full font-semibold">Standard PHU Klinik</span>
        </div>

        <table class="w-full text-sm">
          <tbody>
            <!-- 1. GROSS REVENUE -->
            <tr class="bg-teal-50/70 border-b border-teal-100 font-bold text-teal-900">
              <td class="px-5 py-3" colspan="2">1. PENDAPATAN BRUTO OPERASIONAL (A)</td>
              <td class="px-5 py-3 text-right font-mono">{{ formatCurrency(gross_revenue) }}</td>
            </tr>
            <tr v-for="unit in revenue_by_unit" :key="unit.unit" class="border-b border-slate-100 hover:bg-slate-50">
              <td class="px-5 py-2.5 pl-8 text-slate-700">Pendapatan Unit {{ unit.label }}</td>
              <td class="px-5 py-2.5 text-xs text-slate-400 text-right">Jasmed: {{ formatCurrency(unit.jasmed) }}</td>
              <td class="px-5 py-2.5 text-right font-medium text-teal-700">{{ formatCurrency(unit.gross) }}</td>
            </tr>
            <tr v-if="revenue_by_unit.length === 0">
              <td colspan="3" class="px-5 py-3 text-slate-400 text-center text-xs">Belum ada pendapatan operasional tercatat pada periode ini.</td>
            </tr>

            <!-- 2. JASMED DEDUCTION -->
            <tr class="bg-amber-50/70 border-b border-amber-100 font-bold text-amber-900">
              <td class="px-5 py-3" colspan="2">2. POTONGAN JASA MEDIS (JASMED) DOKTER & PERAWAT (B)</td>
              <td class="px-5 py-3 text-right font-mono text-amber-700">({{ formatCurrency(total_jasmed) }})</td>
            </tr>
            <tr class="border-b border-slate-100 hover:bg-slate-50">
              <td class="px-5 py-2.5 pl-8 text-slate-700" colspan="2">Jasa Medis Dokter</td>
              <td class="px-5 py-2.5 text-right text-amber-700 font-medium">{{ formatCurrency(jasmed_doctor) }}</td>
            </tr>
            <tr class="border-b border-slate-100 hover:bg-slate-50">
              <td class="px-5 py-2.5 pl-8 text-slate-700" colspan="2">Jasa Medis Perawat</td>
              <td class="px-5 py-2.5 text-right text-amber-700 font-medium">{{ formatCurrency(jasmed_nurse) }}</td>
            </tr>

            <!-- 3. NET REVENUE -->
            <tr class="bg-blue-50 border-y-2 border-blue-200 font-bold text-blue-900">
              <td class="px-5 py-3 text-base" colspan="2">PENDAPATAN NETTO OPERASIONAL KLINIK (C = A - B)</td>
              <td class="px-5 py-3 text-right font-mono text-base text-blue-700">{{ formatCurrency(net_operational_revenue) }}</td>
            </tr>

            <!-- 4. OPERATIONAL EXPENSES -->
            <tr class="bg-rose-50/70 border-b border-rose-100 font-bold text-rose-900">
              <td class="px-5 py-3" colspan="2">3. BEBAN BIAYA OPERASIONAL & BEBAN USAHA (D)</td>
              <td class="px-5 py-3 text-right font-mono text-rose-700">({{ formatCurrency(total_expense) }})</td>
            </tr>
            <tr v-for="acc in expenses" :key="acc.code" class="border-b border-slate-100 hover:bg-slate-50">
              <td class="px-5 py-2.5 pl-8" colspan="2">
                <span class="text-xs font-mono text-slate-400 mr-2">{{ acc.code }}</span>
                <span class="text-slate-700">{{ acc.name }}</span>
              </td>
              <td class="px-5 py-2.5 text-right font-medium text-rose-700">{{ formatCurrency(acc.balance) }}</td>
            </tr>
            <tr v-if="expenses.length === 0">
              <td colspan="3" class="px-5 py-3 text-slate-400 text-center text-xs">Tidak ada beban operasional tercatat.</td>
            </tr>

            <!-- 5. FINAL SISA HASIL USAHA (SHU) -->
            <tr :class="['border-t-2 font-bold text-white text-base', shu >= 0 ? 'bg-emerald-700 border-emerald-800' : 'bg-rose-700 border-rose-800']">
              <td class="px-5 py-4" colspan="2">SISA HASIL USAHA (SHU / SURPLUS OPERASIONAL) (C - D)</td>
              <td class="px-5 py-4 text-right font-mono text-xl">{{ formatCurrency(shu) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Interactive SHU Allocation Calculator -->
      <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-5">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
          <div class="flex items-center gap-2">
            <SparklesIcon class="w-5 h-5 text-amber-500" />
            <div>
              <h3 class="font-bold text-slate-800 text-sm">Simulasi Alokasi Pembagian Hasil Usaha (SHU)</h3>
              <p class="text-xs text-slate-400">Atur porsi persentase (%) untuk melihat pembagian alokasi SHU secara langsung.</p>
            </div>
          </div>
          <span :class="['text-xs px-3 py-1 rounded-full font-bold', totalPct === 100 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700']">
            Total Porsi: {{ totalPct }}%
          </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Left Controls -->
          <div class="space-y-4">
            <div>
              <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                <span>Dana Cadangan & Pengembangan Klinik</span>
                <span class="text-teal-600">{{ alloc.dev }}%</span>
              </div>
              <input v-model.number="alloc.dev" type="range" min="0" max="100" class="w-full accent-teal-600" />
            </div>

            <div>
              <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                <span>Jasa Pemilik / Investor / Yayasan</span>
                <span class="text-blue-600">{{ alloc.owner }}%</span>
              </div>
              <input v-model.number="alloc.owner" type="range" min="0" max="100" class="w-full accent-blue-600" />
            </div>

            <div>
              <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                <span>Jasa Pengurus & Manajemen Klinik</span>
                <span class="text-violet-600">{{ alloc.mgmt }}%</span>
              </div>
              <input v-model.number="alloc.mgmt" type="range" min="0" max="100" class="w-full accent-violet-600" />
            </div>

            <div>
              <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                <span>Dana Kesejahteraan Karyawan & Nakes</span>
                <span class="text-emerald-600">{{ alloc.emp }}%</span>
              </div>
              <input v-model.number="alloc.emp" type="range" min="0" max="100" class="w-full accent-emerald-600" />
            </div>

            <div>
              <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                <span>Dana Sosial, Pendidikan & Edukasi</span>
                <span class="text-amber-600">{{ alloc.social }}%</span>
              </div>
              <input v-model.number="alloc.social" type="range" min="0" max="100" class="w-full accent-amber-600" />
            </div>
          </div>

          <!-- Right Calculation Cards -->
          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 space-y-3">
            <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Rincian Nominal Alokasi SHU:</p>

            <div class="flex justify-between items-center bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
              <span class="text-slate-600">Cadangan Pengembangan ({{ alloc.dev }}%)</span>
              <span class="font-bold text-teal-700 font-mono">{{ formatCurrency(allocValues.dev) }}</span>
            </div>

            <div class="flex justify-between items-center bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
              <span class="text-slate-600">Jasa Pemilik / Yayasan ({{ alloc.owner }}%)</span>
              <span class="font-bold text-blue-700 font-mono">{{ formatCurrency(allocValues.owner) }}</span>
            </div>

            <div class="flex justify-between items-center bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
              <span class="text-slate-600">Jasa Pengurus & Manajemen ({{ alloc.mgmt }}%)</span>
              <span class="font-bold text-violet-700 font-mono">{{ formatCurrency(allocValues.mgmt) }}</span>
            </div>

            <div class="flex justify-between items-center bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
              <span class="text-slate-600">Kesejahteraan Karyawan ({{ alloc.emp }}%)</span>
              <span class="font-bold text-emerald-700 font-mono">{{ formatCurrency(allocValues.emp) }}</span>
            </div>

            <div class="flex justify-between items-center bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
              <span class="text-slate-600">Dana Sosial & Edukasi ({{ alloc.social }}%)</span>
              <span class="font-bold text-amber-700 font-mono">{{ formatCurrency(allocValues.social) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Penjelasan Laporan PHU & Rincian Komponen Biaya -->
      <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
          <div class="w-8 h-8 rounded-lg bg-teal-100 flex items-center justify-center text-teal-700">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18c-2.305 0-4.408.867-6 2.292m0-14.25v14.25" />
            </svg>
          </div>
          <div>
            <h2 class="text-base font-bold text-slate-800">Penjelasan Perhitungan Hasil Usaha (PHU) & Komponen Biaya</h2>
            <p class="text-xs text-slate-500">Panduan memahami struktur pendapatan, potongan jasa medis, dan rincian beban operasional klinik</p>
          </div>
        </div>

        <!-- Formula Banner -->
        <div class="bg-gradient-to-r from-slate-900 via-teal-950 to-slate-900 rounded-xl p-4 text-white shadow-inner flex flex-wrap items-center justify-between gap-4">
          <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-teal-300 bg-teal-900/60 px-2.5 py-0.5 rounded-full border border-teal-700/50">Rumus Perhitungan SHU Klinik</span>
            <p class="text-lg font-black text-white mt-1">SHU = (Pendapatan Bruto - Jasmed) - Total Beban Biaya Operasional</p>
          </div>
          <div class="text-xs text-slate-300 max-w-md">
            Sisa Hasil Usaha (SHU) adalah <strong class="text-emerald-300">surplus operasional bersih</strong> klinik yang siap didistribusikan secara transparan untuk pengembangan klinik, pemilik, pengurus, karyawan, dan kegiatan sosial.
          </div>
        </div>

        <!-- Cost Components Breakdown Grid -->
        <div>
          <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-3">Rincian Komponen Biaya-Biaya dalam Laporan PHU:</h3>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- 1. Jasmed -->
            <div class="border border-amber-200 bg-amber-50/50 rounded-xl p-4 space-y-2">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                <h4 class="text-sm font-bold text-amber-900">1. Jasa Medis (Jasmed)</h4>
              </div>
              <p class="text-xs text-slate-600 leading-relaxed">
                Potongan kompensasi/jasa langsung atas tindakan medis dan pemeriksaan pasien yang menjadi hak Tenaga Medis.
              </p>
              <div class="pt-2 border-t border-amber-200/60 text-xs text-slate-700 space-y-1">
                <p class="font-semibold text-amber-800">Cakupan Biaya:</p>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                  <li><strong>Jasmed Dokter:</strong> Jasa konsultasi & visite dokter spesialis/umum</li>
                  <li><strong>Jasmed Perawat/Bidan:</strong> Jasa asuhan keperawatan & kebidanan</li>
                </ul>
              </div>
            </div>

            <!-- 2. Medicines & Medical Supplies -->
            <div class="border border-blue-200 bg-blue-50/50 rounded-xl p-4 space-y-2">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-blue-600"></span>
                <h4 class="text-sm font-bold text-blue-900">2. Obat & BMHP (Medis)</h4>
              </div>
              <p class="text-xs text-slate-600 leading-relaxed">
                Biaya pengadaan dan pemakaian persediaan farmasi medis habis pakai untuk pelayanan pasien.
              </p>
              <div class="pt-2 border-t border-blue-200/60 text-xs text-slate-700 space-y-1">
                <p class="font-semibold text-blue-800">Cakupan Biaya:</p>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                  <li>Pembelian Obat-obatan Resep & OTC dari PBF</li>
                  <li>Bahan Medis Habis Pakai (Spuit, Infus, APD, Kassa)</li>
                </ul>
              </div>
            </div>

            <!-- 3. Operational & Utilities -->
            <div class="border border-rose-200 bg-rose-50/50 rounded-xl p-4 space-y-2">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-rose-600"></span>
                <h4 class="text-sm font-bold text-rose-900">3. Utilitas & Operasional</h4>
              </div>
              <p class="text-xs text-slate-600 leading-relaxed">
                Beban sarana pendukung operasional fasilitas gedung dan layanan kesehatan harian.
              </p>
              <div class="pt-2 border-t border-rose-200/60 text-xs text-slate-700 space-y-1">
                <p class="font-semibold text-rose-800">Cakupan Biaya:</p>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                  <li>Tagihan Listrik PLN & Air PDAM Klinik</li>
                  <li>Langganan Internet Dedicated & Telepon Klinik</li>
                </ul>
              </div>
            </div>

            <!-- 4. Maintenance -->
            <div class="border border-violet-200 bg-violet-50/50 rounded-xl p-4 space-y-2">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-violet-600"></span>
                <h4 class="text-sm font-bold text-violet-900">4. Pemeliharaan & Alkes</h4>
              </div>
              <p class="text-xs text-slate-600 leading-relaxed">
                Biaya perawatan fasilitas fisik, kalibrasi instrumen medis, dan perbaikan sarana klinik.
              </p>
              <div class="pt-2 border-t border-violet-200/60 text-xs text-slate-700 space-y-1">
                <p class="font-semibold text-violet-800">Cakupan Biaya:</p>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                  <li>Servis AC Rutin & Kebersihan Ruang Inap/Poli</li>
                  <li>Kalibrasi & Servis Peralatan Medis Poli/Lab</li>
                </ul>
              </div>
            </div>

            <!-- 5. Petty Cash & Admin -->
            <div class="border border-teal-200 bg-teal-50/50 rounded-xl p-4 space-y-2">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-teal-600"></span>
                <h4 class="text-sm font-bold text-teal-900">5. Kas Kecil & Administrasi</h4>
              </div>
              <p class="text-xs text-slate-600 leading-relaxed">
                Pengeluaran kas kecil operasional sehari-hari dan biaya administrasi perkantoran.
              </p>
              <div class="pt-2 border-t border-teal-200/60 text-xs text-slate-700 space-y-1">
                <p class="font-semibold text-teal-800">Cakupan Biaya:</p>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                  <li>Pembelian ATK, Kwitansi, Cetak Form RM</li>
                  <li>Konsumsi Rapat Koordinasi & Biaya Perizinan</li>
                </ul>
              </div>
            </div>

            <!-- 6. Payroll Staff -->
            <div class="border border-emerald-200 bg-emerald-50/50 rounded-xl p-4 space-y-2">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-emerald-600"></span>
                <h4 class="text-sm font-bold text-emerald-900">6. Gaji Non-Jasmed & Pegawai</h4>
              </div>
              <p class="text-xs text-slate-600 leading-relaxed">
                Beban kompensasi tetap bulanan untuk staf administrasi, keuangan, kasir, dan penunjang.
              </p>
              <div class="pt-2 border-t border-emerald-200/60 text-xs text-slate-700 space-y-1">
                <p class="font-semibold text-emerald-800">Cakupan Biaya:</p>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                  <li>Gaji Pokok & Tunjangan Jabatan Karyawan</li>
                  <li>Uang Shift Malam & Uang Lembur Pegawai</li>
                </ul>
              </div>
            </div>
          </div>
        </div>

        <!-- Allocation Policy Card -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2">
          <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-teal-600">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
            </svg>
            Kebijakan Distribusi Alokasi SHU Klinik (Standard Klinik Pratama)
          </h4>
          <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-xs">
            <div class="bg-white p-2.5 rounded-lg border border-slate-200 text-center">
              <span class="block font-bold text-teal-700">40%</span>
              <span class="text-[10px] text-slate-600">Cadangan & Pengembangan</span>
            </div>
            <div class="bg-white p-2.5 rounded-lg border border-slate-200 text-center">
              <span class="block font-bold text-blue-700">30%</span>
              <span class="text-[10px] text-slate-600">Jasa Pemilik / Investor</span>
            </div>
            <div class="bg-white p-2.5 rounded-lg border border-slate-200 text-center">
              <span class="block font-bold text-violet-700">15%</span>
              <span class="text-[10px] text-slate-600">Jasa Pengurus & Manajemen</span>
            </div>
            <div class="bg-white p-2.5 rounded-lg border border-slate-200 text-center">
              <span class="block font-bold text-emerald-700">10%</span>
              <span class="text-[10px] text-slate-600">Kesejahteraan Karyawan</span>
            </div>
            <div class="bg-white p-2.5 rounded-lg border border-slate-200 text-center">
              <span class="block font-bold text-amber-700">5%</span>
              <span class="text-[10px] text-slate-600">Dana Sosial & Edukasi</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
