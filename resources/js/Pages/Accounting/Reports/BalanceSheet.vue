<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { router } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import { PrinterIcon, ExclamationTriangleIcon, CheckCircleIcon, InformationCircleIcon } from '@heroicons/vue/24/outline'
import { formatCurrency } from '@/Utils/formatters'

const props = defineProps({
  assets: Array,
  total_assets: Number,
  prev_total_assets: Number,
  liabilities: Array,
  total_liabilities: Number,
  prev_total_liabilities: Number,
  equity: Array,
  total_equity: Number,
  prev_total_equity: Number,
  net_income: Number,
  prev_net_income: Number,
  period: Object,
  discrepancy: Number,
  prev_discrepancy: Number,
  is_balanced: Boolean,
  unbalanced_entries: Array,
})

const periodType = ref(props.period.type || 'monthly')
const filterYear = ref(props.period.year)
const filterMonth = ref(props.period.month || 1)
const showDiagnostic = ref(false)

const months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']

const applyFilter = () => {
  router.get('/accounting/reports/balance-sheet', {
    period_type: periodType.value,
    year: filterYear.value,
    month: periodType.value === 'monthly' ? filterMonth.value : null
  }, { preserveState: true })
}

const printPdf = () => {
  const params = new URLSearchParams({
    period_type: periodType.value,
    year: filterYear.value,
    ...(periodType.value === 'monthly' ? { month: filterMonth.value } : {})
  })
  window.open(`/accounting/reports/balance-sheet/print?${params.toString()}`, '_blank')
}

const currentPasiva = computed(() => props.total_liabilities + props.total_equity)
const prevPasiva = computed(() => (props.prev_total_liabilities || 0) + (props.prev_total_equity || 0))

const currentDiff = computed(() => props.discrepancy !== undefined ? props.discrepancy : props.total_assets - currentPasiva.value)
const prevDiff = computed(() => props.prev_discrepancy !== undefined ? props.prev_discrepancy : (props.prev_total_assets || 0) - prevPasiva.value)

const isCurrentBalanced = computed(() => Math.abs(currentDiff.value) < 1)
const isPrevBalanced = computed(() => Math.abs(prevDiff.value) < 1)
const isBalanced = computed(() => props.is_balanced !== undefined ? props.is_balanced : (isCurrentBalanced.value && isPrevBalanced.value))
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Neraca Komparatif (Balance Sheet)</h1>
    </template>

    <div class="space-y-5">
      <!-- Period Filter -->
      <div class="bg-white rounded-xl border border-slate-200 p-4 flex gap-3 items-end flex-wrap">
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Tipe Periode</label>
          <select v-model="periodType" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
            <option value="monthly">Bulanan</option>
            <option value="yearly">Tahunan</option>
          </select>
        </div>
        <div v-if="periodType === 'monthly'">
          <label class="block text-xs font-medium text-slate-700 mb-1">Bulan</label>
          <select v-model="filterMonth" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
            <option v-for="(name, i) in months" :key="i" :value="i" v-if="i > 0">{{ name }}</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Tahun</label>
          <input v-model="filterYear" type="number" class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-24 focus:ring-2 focus:ring-emerald-500" />
        </div>
        <button @click="applyFilter" class="bg-slate-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-slate-800 font-medium">Tampilkan</button>
        <button @click="printPdf" class="bg-rose-600 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-1.5 hover:bg-rose-700 font-medium shadow-sm">
          <PrinterIcon class="w-4 h-4" /> Cetak PDF
        </button>
        <button @click="showDiagnostic = !showDiagnostic" class="bg-slate-100 text-slate-700 px-3 py-2 rounded-lg text-xs font-semibold hover:bg-slate-200 flex items-center gap-1">
          <InformationCircleIcon class="w-4 h-4 text-blue-600" /> Diagnostik Perhitungan
        </button>

        <div class="ml-auto">
          <span :class="['text-xs px-3 py-2 rounded-full font-medium inline-flex items-center gap-1.5', isBalanced ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700 font-bold animate-pulse']">
            <CheckCircleIcon v-if="isBalanced" class="w-4 h-4 text-emerald-600" />
            <ExclamationTriangleIcon v-else class="w-4 h-4 text-red-600" />
            {{ isBalanced ? '✓ Neraca Balance' : `⚠ Neraca Tidak Balance! (Selisih: ${formatCurrency(currentDiff)})` }}
          </span>
        </div>
      </div>

      <!-- Imbalance Alert Panel (Shown if not balanced or toggled) -->
      <div v-if="!isBalanced || showDiagnostic" class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-5 space-y-4 shadow-sm">
        <div class="flex items-start gap-3">
          <ExclamationTriangleIcon class="w-6 h-6 text-amber-600 flex-shrink-0 mt-0.5" />
          <div class="flex-1">
            <h3 class="text-sm font-bold text-amber-900">Analisis & Diagnostik Perhitungan Neraca Tidak Balance</h3>
            <p class="text-xs text-amber-800 mt-0.5">
              Neraca dinyatakan <strong class="underline">TIDAK BALANCE</strong> apabila penjumlahan Total Aset (Aktiva) tidak sama dengan penjumlahan Total Kewajiban dan Ekuitas (Pasiva).
            </p>
          </div>
        </div>

        <!-- Discrepancy Breakdown Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-white p-4 rounded-xl border border-amber-200 text-xs">
          <div>
            <span class="text-slate-400 font-medium">1. Total Aset (Aktiva):</span>
            <p class="text-sm font-bold text-blue-700 mt-0.5">{{ formatCurrency(total_assets) }}</p>
          </div>
          <div>
            <span class="text-slate-400 font-medium">2. Total Pasiva (Kewajiban + Ekuitas):</span>
            <p class="text-sm font-bold text-emerald-700 mt-0.5">{{ formatCurrency(currentPasiva) }}</p>
          </div>
          <div class="bg-rose-50 p-2.5 rounded-lg border border-rose-200">
            <span class="text-rose-600 font-bold uppercase tracking-wider text-[10px]">Selisih Ketidakseimbangan (Δ):</span>
            <p class="text-base font-black text-rose-700 mt-0.5">{{ formatCurrency(currentDiff) }}</p>
          </div>
        </div>

        <!-- 4 Key Causes Explanation -->
        <div class="space-y-2 text-xs text-slate-700 bg-white p-4 rounded-xl border border-amber-200">
          <p class="font-bold text-slate-800 border-b border-slate-100 pb-1.5">Empat Komponen Utama Penyebab Neraca Tidak Balance:</p>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-[11px]">
            <div class="space-y-1 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
              <p class="font-bold text-blue-800">A. Laba/Rugi Berjalan Belum Masuk Ekuitas</p>
              <p class="text-slate-600">
                Formula: <code class="bg-white px-1 py-0.5 rounded border text-blue-700">Laba = Total Pendapatan - Total Beban</code>.
                Jika akun Laba Berjalan tidak diakumulasikan ke Ekuitas, Pasiva akan berkurang/lebih dari Aktiva sebesar nilai Laba.
              </p>
            </div>

            <div class="space-y-1 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
              <p class="font-bold text-rose-800">B. Jurnal Umum Tidak Seimbang (Debit ≠ Kredit)</p>
              <p class="text-slate-600">
                Formula: <code class="bg-white px-1 py-0.5 rounded border text-rose-700">Σ Debit ≠ Σ Kredit</code> pada satu jurnal entry.
                Misal, Debit Kas Rp 1.000.000 namun Kredit Pendapatan Rp 800.000 (Selisih Rp 200.000).
              </p>
            </div>

            <div class="space-y-1 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
              <p class="font-bold text-amber-800">C. Kesalahan Normal Balance Akun</p>
              <p class="text-slate-600">
                Akun Aset bernormal balance <code class="bg-white px-1 py-0.5 rounded border text-amber-700">Debit</code>. Jika salah diset <code class="bg-white px-1 py-0.5 rounded border text-amber-700">Kredit</code>, saldonya terhitung terbalik (<code class="bg-white px-1 py-0.5 rounded border">-Balance</code>).
              </p>
            </div>

            <div class="space-y-1 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
              <p class="font-bold text-purple-800">D. Transaksi Gantung / Suspense / Void Sebagian</p>
              <p class="text-slate-600">
                Adanya transaksi draft atau void di mana saldo kas sudah terpotong namun ayat jurnal tandingannya belum terposting.
              </p>
            </div>
          </div>

          <!-- Unbalanced entries list if any found -->
          <div v-if="unbalanced_entries && unbalanced_entries.length > 0" class="mt-3 pt-2 border-t border-slate-200">
            <p class="font-bold text-rose-700 text-xs mb-1">Ditemukan {{ unbalanced_entries.length }} Jurnal Tidak Seimbang di Database:</p>
            <div class="space-y-1">
              <div v-for="e in unbalanced_entries" :key="e.id" class="flex items-center justify-between bg-rose-100/60 p-2 rounded text-[11px] text-rose-900 font-mono">
                <span>Jurnal #{{ e.entry_number || e.id }}: {{ e.description }}</span>
                <span>Debit: {{ formatCurrency(e.debit) }} | Kredit: {{ formatCurrency(e.credit) }} | Selisih: {{ formatCurrency(e.diff) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Balance Sheet -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- ASSETS -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
          <div class="bg-blue-600 px-5 py-3">
            <h2 class="text-white font-semibold text-sm">ASET</h2>
          </div>
          <table class="w-full text-sm">
            <thead class="bg-slate-50 text-[11px] font-semibold text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="px-5 py-2.5 text-left">Nama Akun</th>
                <th class="px-4 py-2.5 text-right border-l border-slate-200 bg-slate-100/60 w-36">{{ period.prev_label }}</th>
                <th class="px-4 py-2.5 text-right border-l border-slate-200 bg-blue-50/60 text-blue-800 w-36">{{ period.current_label }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="acc in assets" :key="acc.code" class="border-b border-slate-100 hover:bg-slate-50">
                <td class="px-5 py-2.5">
                  <span class="text-xs text-slate-400 font-mono mr-2">{{ acc.code }}</span>
                  <span class="text-slate-700 font-medium">{{ acc.name }}</span>
                </td>
                <td class="px-4 py-2.5 text-right font-medium text-slate-500 border-l border-slate-100" :class="acc.prev_balance < 0 ? 'text-red-600' : ''">
                  {{ formatCurrency(acc.prev_balance) }}
                </td>
                <td class="px-4 py-2.5 text-right font-semibold text-slate-800 border-l border-slate-100 bg-blue-50/20" :class="acc.balance < 0 ? 'text-red-600' : ''">
                  {{ formatCurrency(acc.balance) }}
                </td>
              </tr>
              <tr v-if="assets.length === 0">
                <td colspan="3" class="px-5 py-4 text-slate-400 text-center text-xs">Tidak ada data aset pada periode ini.</td>
              </tr>
            </tbody>
            <tfoot class="bg-blue-50/80 border-t-2 border-blue-200">
              <tr>
                <td class="px-5 py-3 font-bold text-blue-900">TOTAL ASET</td>
                <td class="px-4 py-3 text-right font-bold text-blue-700 border-l border-blue-200/60">{{ formatCurrency(prev_total_assets) }}</td>
                <td class="px-4 py-3 text-right font-bold text-blue-900 border-l border-blue-200/60 bg-blue-100/40">{{ formatCurrency(total_assets) }}</td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- LIABILITIES + EQUITY -->
        <div class="space-y-4">
          <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="bg-rose-600 px-5 py-3">
              <h2 class="text-white font-semibold text-sm">KEWAJIBAN</h2>
            </div>
            <table class="w-full text-sm">
              <thead class="bg-slate-50 text-[11px] font-semibold text-slate-500 uppercase border-b border-slate-200">
                <tr>
                  <th class="px-5 py-2.5 text-left">Nama Akun</th>
                  <th class="px-4 py-2.5 text-right border-l border-slate-200 bg-slate-100/60 w-36">{{ period.prev_label }}</th>
                  <th class="px-4 py-2.5 text-right border-l border-slate-200 bg-rose-50/60 text-rose-800 w-36">{{ period.current_label }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="acc in liabilities" :key="acc.code" class="border-b border-slate-100 hover:bg-slate-50">
                  <td class="px-5 py-2.5">
                    <span class="text-xs text-slate-400 font-mono mr-2">{{ acc.code }}</span>
                    <span class="text-slate-700 font-medium">{{ acc.name }}</span>
                  </td>
                  <td class="px-4 py-2.5 text-right font-medium text-slate-500 border-l border-slate-100">
                    {{ formatCurrency(acc.prev_balance) }}
                  </td>
                  <td class="px-4 py-2.5 text-right font-semibold text-slate-800 border-l border-slate-100 bg-rose-50/20">
                    {{ formatCurrency(acc.balance) }}
                  </td>
                </tr>
                <tr v-if="liabilities.length === 0">
                  <td colspan="3" class="px-5 py-4 text-slate-400 text-center text-xs">Tidak ada kewajiban.</td>
                </tr>
              </tbody>
              <tfoot class="bg-rose-50/80 border-t-2 border-rose-200">
                <tr>
                  <td class="px-5 py-3 font-bold text-rose-900">TOTAL KEWAJIBAN</td>
                  <td class="px-4 py-3 text-right font-bold text-rose-700 border-l border-rose-200/60">{{ formatCurrency(prev_total_liabilities) }}</td>
                  <td class="px-4 py-3 text-right font-bold text-rose-900 border-l border-rose-200/60 bg-rose-100/40">{{ formatCurrency(total_liabilities) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>

          <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="bg-emerald-600 px-5 py-3">
              <h2 class="text-white font-semibold text-sm">EKUITAS</h2>
            </div>
            <table class="w-full text-sm">
              <thead class="bg-slate-50 text-[11px] font-semibold text-slate-500 uppercase border-b border-slate-200">
                <tr>
                  <th class="px-5 py-2.5 text-left">Nama Akun</th>
                  <th class="px-4 py-2.5 text-right border-l border-slate-200 bg-slate-100/60 w-36">{{ period.prev_label }}</th>
                  <th class="px-4 py-2.5 text-right border-l border-slate-200 bg-emerald-50/60 text-emerald-800 w-36">{{ period.current_label }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="acc in equity" :key="acc.code" class="border-b border-slate-100 hover:bg-slate-50">
                  <td class="px-5 py-2.5">
                    <span class="text-xs text-slate-400 font-mono mr-2">{{ acc.code }}</span>
                    <span class="text-slate-700 font-medium">{{ acc.name }}</span>
                  </td>
                  <td class="px-4 py-2.5 text-right font-medium text-slate-500 border-l border-slate-100">
                    {{ formatCurrency(acc.prev_balance) }}
                  </td>
                  <td class="px-4 py-2.5 text-right font-semibold text-slate-800 border-l border-slate-100 bg-emerald-50/20">
                    {{ formatCurrency(acc.balance) }}
                  </td>
                </tr>
                <tr class="border-b border-slate-100 bg-emerald-50/50 font-medium">
                  <td class="px-5 py-2.5 text-emerald-800">Laba/Rugi Periode Berjalan</td>
                  <td class="px-4 py-2.5 text-right border-l border-slate-100" :class="prev_net_income >= 0 ? 'text-emerald-700' : 'text-red-600'">
                    {{ formatCurrency(prev_net_income) }}
                  </td>
                  <td class="px-4 py-2.5 text-right border-l border-slate-100 bg-emerald-100/40" :class="net_income >= 0 ? 'text-emerald-800 font-bold' : 'text-red-600 font-bold'">
                    {{ formatCurrency(net_income) }}
                  </td>
                </tr>
              </tbody>
              <tfoot class="bg-emerald-100/80 border-t-2 border-emerald-300">
                <tr>
                  <td class="px-5 py-3 font-bold text-emerald-900">TOTAL EKUITAS</td>
                  <td class="px-4 py-3 text-right font-bold text-emerald-700 border-l border-emerald-200">{{ formatCurrency(prev_total_equity) }}</td>
                  <td class="px-4 py-3 text-right font-bold text-emerald-900 border-l border-emerald-200 bg-emerald-200/40">{{ formatCurrency(total_equity) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>

          <div class="bg-slate-900 text-white rounded-xl p-4 space-y-2 shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-300 border-b border-slate-700/80 pb-2">
              <span>TOTAL PASIVA ({{ period.prev_label }})</span>
              <span class="font-bold text-sm text-slate-200">{{ formatCurrency(prev_total_liabilities + prev_total_equity) }}</span>
            </div>
            <div class="flex items-center justify-between pt-1">
              <span class="font-bold text-sm">TOTAL PASIVA ({{ period.current_label }})</span>
              <span class="font-black text-xl text-emerald-400">{{ formatCurrency(total_liabilities + total_equity) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Penjelasan Laporan Neraca -->
      <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
          <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18c-2.305 0-4.408.867-6 2.292m0-14.25v14.25" />
            </svg>
          </div>
          <div>
            <h2 class="text-base font-bold text-slate-800">Penjelasan & Panduan Laporan Neraca (Balance Sheet)</h2>
            <p class="text-xs text-slate-500">Memahami posisi keuangan, aset, utang, dan ekuitas bersih Klinik Warno Husada</p>
          </div>
        </div>

        <!-- Formula Banner -->
        <div class="bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 rounded-xl p-4 text-white shadow-inner flex flex-wrap items-center justify-between gap-4">
          <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-blue-300 bg-blue-900/60 px-2.5 py-0.5 rounded-full border border-blue-700/50">Persamaan Dasar Akuntansi</span>
            <p class="text-lg font-black text-white mt-1">Aset = Kewajiban (Liabilitas) + Ekuitas (Modal)</p>
          </div>
          <div class="text-xs text-slate-300 max-w-md">
            Nilai <strong class="text-blue-300">Total Aset</strong> harus selalu <strong class="text-emerald-300">SEIMBANG (Balance)</strong> dengan penjumlahan <strong class="text-rose-300">Total Kewajiban</strong> dan <strong class="text-emerald-300">Total Ekuitas</strong> pada tanggal pelaporan.
          </div>
        </div>

        <!-- 3 Pillars Explanation Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <!-- Aset -->
          <div class="border border-blue-200 bg-blue-50/50 rounded-xl p-4 space-y-2">
            <div class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-blue-600"></span>
              <h3 class="text-sm font-bold text-blue-900">1. ASET (AKTIVA)</h3>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
              Seluruh sumber daya ekonomi dan kekayaan milik klinik yang diharapkan memberikan manfaat finansial di masa mendatang.
            </p>
            <div class="pt-2 border-t border-blue-200/60 text-xs text-slate-700 space-y-1">
              <p class="font-semibold text-blue-800">Komponen Utama:</p>
              <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                <li>Kas Klinik & Saldo Bank</li>
                <li>Piutang Pasien & Klaim BPJS/Asuransi</li>
                <li>Stok Obat & Bahan Medis Habis Pakai (BMHP)</li>
                <li>Peralatan Medis & Maintenance Alkes</li>
              </ul>
            </div>
          </div>

          <!-- Kewajiban -->
          <div class="border border-rose-200 bg-rose-50/50 rounded-xl p-4 space-y-2">
            <div class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-rose-600"></span>
              <h3 class="text-sm font-bold text-rose-900">2. KEWAJIBAN (PASIVA)</h3>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
              Seluruh utang dan kewajiban keuangan klinik kepada pihak ketiga (supplier, PBF, bank) yang harus dilunasi sesuai jatuh tempo.
            </p>
            <div class="pt-2 border-t border-rose-200/60 text-xs text-slate-700 space-y-1">
              <p class="font-semibold text-rose-800">Komponen Utama:</p>
              <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                <li>Utang Pembelian Obat ke Distributor / PBF</li>
                <li>Utang Biaya Operasional & Gaji Karyawan</li>
                <li>Pengajuan Kas Kecil (Petty Cash Disbursed)</li>
                <li>Kewajiban Jangka Pendek & Jangka Panjang</li>
              </ul>
            </div>
          </div>

          <!-- Ekuitas -->
          <div class="border border-emerald-200 bg-emerald-50/50 rounded-xl p-4 space-y-2">
            <div class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-emerald-600"></span>
              <h3 class="text-sm font-bold text-emerald-900">3. EKUITAS (MODAL BERSIH)</h3>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
              Hak klaim bersih pemilik atas kekayaan klinik setelah seluruh kewajiban/utang dilunasi sepenuhnya.
            </p>
            <div class="pt-2 border-t border-emerald-200/60 text-xs text-slate-700 space-y-1">
              <p class="font-semibold text-emerald-800">Komponen Utama:</p>
              <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-0.5">
                <li>Setoran Modal Awal Pemilik Klinik</li>
                <li>Laba Ditahan (Retained Earnings)</li>
                <li><strong class="text-emerald-700">Laba/Rugi Periode Berjalan</strong> (Pendapatan - Total Biaya)</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
