<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import { PrinterIcon } from '@heroicons/vue/24/outline'
import { formatCurrency } from '@/Utils/formatters'

const props = defineProps({
  revenues: Array,
  total_revenue: Number,
  expenses: Array,
  total_expense: Number,
  net_income: Number,
  period: Object,
})

const periodType = ref(props.period.type || 'monthly')
const filterYear = ref(props.period.year)
const filterMonth = ref(props.period.month || 1)
const months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']

const applyFilter = () => {
  router.get('/accounting/reports/profit-loss', {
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
  window.open(`/accounting/reports/profit-loss/print?${params.toString()}`, '_blank')
}
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Laporan Laba Rugi (P&L)</h1>
    </template>

    <div class="space-y-5">
      <!-- Filter -->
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
        <div class="ml-auto">
          <p class="text-xs text-slate-400 font-medium">
            Periode: {{ period.type === 'yearly' ? 'Tahun ' + period.year : months[period.month] + ' ' + period.year }}
          </p>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-3 gap-4">
        <div class="bg-emerald-50 rounded-xl border border-emerald-200 p-4 text-center">
          <p class="text-xs text-emerald-600 uppercase tracking-wide font-semibold">Total Pendapatan</p>
          <p class="text-2xl font-bold text-emerald-700 mt-1">{{ formatCurrency(total_revenue) }}</p>
        </div>
        <div class="bg-rose-50 rounded-xl border border-rose-200 p-4 text-center">
          <p class="text-xs text-rose-600 uppercase tracking-wide font-semibold">Total Biaya</p>
          <p class="text-2xl font-bold text-rose-700 mt-1">{{ formatCurrency(total_expense) }}</p>
        </div>
        <div :class="['rounded-xl border p-4 text-center', net_income >= 0 ? 'bg-blue-50 border-blue-200' : 'bg-orange-50 border-orange-200']">
          <p :class="['text-xs uppercase tracking-wide font-semibold', net_income >= 0 ? 'text-blue-600' : 'text-orange-600']">{{ net_income >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}</p>
          <p :class="['text-2xl font-bold mt-1', net_income >= 0 ? 'text-blue-700' : 'text-orange-700']">{{ formatCurrency(Math.abs(net_income)) }}</p>
        </div>
      </div>

      <!-- Detail Table -->
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <tbody>
              <!-- Revenue Section -->
              <tr class="bg-emerald-600">
                <td colspan="2" class="px-5 py-3 text-white font-bold">PENDAPATAN</td>
              </tr>
              <tr v-for="acc in revenues" :key="acc.code" class="border-b border-slate-100 hover:bg-slate-50">
                <td class="px-5 py-2.5">
                  <span class="text-xs text-slate-400 font-mono mr-2">{{ acc.code }}</span>
                  {{ acc.name }}
                </td>
                <td class="px-5 py-2.5 text-right font-medium text-emerald-700">{{ formatCurrency(acc.balance) }}</td>
              </tr>
              <tr v-if="revenues.length === 0">
                <td colspan="2" class="px-5 py-3 text-slate-400 text-center text-xs">Tidak ada pendapatan pada periode ini.</td>
              </tr>
              <tr class="bg-emerald-50">
                <td class="px-5 py-3 font-bold text-emerald-800">TOTAL PENDAPATAN</td>
                <td class="px-5 py-3 text-right font-bold text-emerald-800">{{ formatCurrency(total_revenue) }}</td>
              </tr>

              <!-- Expense Section -->
              <tr class="bg-rose-600">
                <td colspan="2" class="px-5 py-3 text-white font-bold">BIAYA OPERASIONAL</td>
              </tr>
              <tr v-for="acc in expenses" :key="acc.code" class="border-b border-slate-100 hover:bg-slate-50">
                <td class="px-5 py-2.5">
                  <span class="text-xs text-slate-400 font-mono mr-2">{{ acc.code }}</span>
                  {{ acc.name }}
                </td>
                <td class="px-5 py-2.5 text-right font-medium text-rose-700">{{ formatCurrency(acc.balance) }}</td>
              </tr>
              <tr v-if="expenses.length === 0">
                <td colspan="2" class="px-5 py-3 text-slate-400 text-center text-xs">Tidak ada biaya pada periode ini.</td>
              </tr>
              <tr class="bg-rose-50">
                <td class="px-5 py-3 font-bold text-rose-800">TOTAL BIAYA</td>
                <td class="px-5 py-3 text-right font-bold text-rose-800">{{ formatCurrency(total_expense) }}</td>
              </tr>

              <!-- Net Income -->
              <tr :class="['border-t-2', net_income >= 0 ? 'border-emerald-400 bg-emerald-700' : 'border-orange-400 bg-orange-700']">
                <td class="px-5 py-4 font-bold text-white text-base">{{ net_income >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' }}</td>
                <td class="px-5 py-4 text-right font-bold text-white text-xl">{{ formatCurrency(net_income) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
