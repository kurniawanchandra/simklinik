<script setup>
import { computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeftIcon, PrinterIcon, CheckCircleIcon, CalendarDaysIcon } from '@heroicons/vue/24/outline'
import { formatCurrency, formatDate } from '@/Utils/formatters'

const props = defineProps({ period: Object })

const positionLabel = {
  doctor: 'Dokter', nurse: 'Perawat', midwife: 'Bidan',
  pharmacist: 'Apoteker', admin: 'Admin', general: 'Umum'
}

const canFinalize = props.period.status === 'processing'

const totalBasicSalary = computed(() => (props.period.items || []).reduce((acc, item) => acc + Number(item.basic_salary || 0), 0))
const totalBpjsKes = computed(() => (props.period.items || []).reduce((acc, item) => acc + Number(item.bpjs_kes_deduction || 0), 0))
const totalBpjsTk = computed(() => (props.period.items || []).reduce((acc, item) => acc + Number(item.bpjs_jht_deduction || 0) + Number(item.bpjs_jp_deduction || 0), 0))

const finalize = () => {
  if (confirm(`Finalisasi payroll ${props.period.name}? Jurnal akuntansi akan ter-generate dan payroll tidak dapat diubah.`)) {
    router.post(`/payroll/${props.period.id}/finalize`, {}, { preserveScroll: true })
  }
}

const printPayslip = (itemId) => {
  window.open(`/payroll/payslip/${itemId}/print`, '_blank')
}
</script>

<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
          <Link href="/payroll" class="text-slate-400 hover:text-slate-600"><ArrowLeftIcon class="w-5 h-5" /></Link>
          <div>
            <h1 class="text-lg font-semibold text-slate-800">Payroll {{ period.name }}</h1>
            <p class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
              <CalendarDaysIcon class="w-3.5 h-3.5 text-indigo-500" />
              <span>Tanggal Pembayaran Gaji: <strong>{{ period.payment_date ? formatDate(period.payment_date) : 'Akhir Bulan' }}</strong></span>
            </p>
          </div>
        </div>
      </div>
    </template>

    <div class="space-y-5">
      <!-- Period Summary Cards -->
      <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
          <p class="text-xs font-medium text-slate-500">Jumlah Karyawan</p>
          <p class="text-xl font-bold text-slate-800 mt-1">{{ period.items?.length || 0 }} Orang</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
          <p class="text-xs font-medium text-slate-500">Total Gaji Pokok</p>
          <p class="text-xl font-bold text-slate-800 mt-1">{{ formatCurrency(totalBasicSalary) }}</p>
        </div>
        <div class="bg-rose-50/60 rounded-xl border border-rose-200 p-4">
          <p class="text-xs font-medium text-rose-600">Potongan BPJS Kes (1%)</p>
          <p class="text-xl font-bold text-rose-700 mt-1">({{ formatCurrency(totalBpjsKes) }})</p>
        </div>
        <div class="bg-amber-50/60 rounded-xl border border-amber-200 p-4">
          <p class="text-xs font-medium text-amber-700">Potongan BPJS TK (3%)</p>
          <p class="text-xl font-bold text-amber-800 mt-1">({{ formatCurrency(totalBpjsTk) }})</p>
        </div>
        <div class="bg-emerald-50 rounded-xl border border-emerald-200 p-4 col-span-2 sm:col-span-1">
          <p class="text-xs font-medium text-emerald-600">Gaji Bersih Akhir Bulan</p>
          <p class="text-xl font-bold text-emerald-700 mt-1">{{ formatCurrency(period.total_net) }}</p>
        </div>
      </div>

      <!-- Finalize Button -->
      <div v-if="canFinalize" class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex items-center justify-between">
        <div>
          <p class="text-sm font-semibold text-amber-800">Payroll siap difinalisasi & di-transfer di akhir bulan</p>
          <p class="text-xs text-amber-600 mt-0.5">Setelah finalisasi, jurnal akuntansi akan ter-generate otomatis</p>
        </div>
        <button @click="finalize" class="bg-amber-600 text-white px-5 py-2.5 rounded-lg text-sm font-medium hover:bg-amber-700 flex items-center gap-2">
          <CheckCircleIcon class="w-4 h-4" /> Finalisasi Payroll
        </button>
      </div>

      <!-- Payroll Items Table -->
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
          <h2 class="font-semibold text-slate-800 text-sm">Rincian Gaji Pokok & Potongan BPJS Karyawan</h2>
          <span class="text-xs bg-indigo-50 text-indigo-700 border border-indigo-200 px-2.5 py-1 rounded-full font-medium">
            Pembayaran: Akhir Bulan ({{ period.payment_date ? formatDate(period.payment_date) : 'Tgl Terakhir' }})
          </span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-50">
              <tr>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Karyawan</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Gaji Pokok</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Tunjangan</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">BPJS Kes (1%)</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">BPJS TK (3%)</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Total Potongan</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Gaji Bersih Diterima</th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Slip</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="item in period.items" :key="item.id" class="hover:bg-slate-50">
                <td class="px-4 py-3">
                  <p class="font-medium text-slate-800">{{ item.employee?.name }}</p>
                  <p class="text-xs text-slate-400">{{ positionLabel[item.employee?.position] }} · {{ item.present_days }}/{{ item.working_days }} hari</p>
                </td>
                <td class="px-4 py-3 text-right font-medium text-slate-700">{{ formatCurrency(item.basic_salary) }}</td>
                <td class="px-4 py-3 text-right text-slate-700">{{ formatCurrency(item.position_allowance + item.shift_allowance + item.medical_incentive) }}</td>
                <td class="px-4 py-3 text-right text-rose-600">({{ formatCurrency(item.bpjs_kes_deduction) }})</td>
                <td class="px-4 py-3 text-right text-amber-700">({{ formatCurrency(item.bpjs_jht_deduction + item.bpjs_jp_deduction) }})</td>
                <td class="px-4 py-3 text-right font-medium text-rose-600">({{ formatCurrency(item.total_deduction) }})</td>
                <td class="px-4 py-3 text-right font-bold text-emerald-700">{{ formatCurrency(item.net_salary) }}</td>
                <td class="px-4 py-3 text-center">
                  <button @click="printPayslip(item.id)" class="text-blue-500 hover:text-blue-700 p-1 rounded hover:bg-blue-50" title="Cetak Slip Gaji">
                    <PrinterIcon class="w-4 h-4" />
                  </button>
                </td>
              </tr>
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200">
              <tr>
                <td class="px-4 py-3 font-semibold text-slate-700">TOTAL SELURUH KARYAWAN</td>
                <td class="px-4 py-3 text-right font-bold text-slate-800">{{ formatCurrency(totalBasicSalary) }}</td>
                <td></td>
                <td class="px-4 py-3 text-right font-bold text-rose-600">({{ formatCurrency(totalBpjsKes) }})</td>
                <td class="px-4 py-3 text-right font-bold text-amber-700">({{ formatCurrency(totalBpjsTk) }})</td>
                <td class="px-4 py-3 text-right font-bold text-rose-600">({{ formatCurrency(period.total_deduction) }})</td>
                <td class="px-4 py-3 text-right font-bold text-emerald-700 text-base">{{ formatCurrency(period.total_net) }}</td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
