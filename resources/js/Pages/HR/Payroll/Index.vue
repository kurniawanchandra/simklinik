<script setup>
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link, useForm } from '@inertiajs/vue3'
import { PlusIcon, EyeIcon } from '@heroicons/vue/24/outline'

const props = defineProps({ periods: Object })

const showGenerate = ref(false)
const form = useForm({ month: new Date().getMonth() + 1, year: new Date().getFullYear() })

const months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']
import { formatCurrency, formatDate } from '@/Utils/formatters'

const statusConfig = {
  draft: { color: 'bg-slate-100 text-slate-600', label: 'Draft' },
  processing: { color: 'bg-blue-100 text-blue-700', label: 'Processing' },
  finalized: { color: 'bg-amber-100 text-amber-700', label: 'Finalized' },
  paid: { color: 'bg-emerald-100 text-emerald-700', label: 'Dibayar' },
}

const generate = () => {
  form.post('/payroll/generate', { onSuccess: () => { showGenerate.value = false } })
}
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Penggajian (Payroll)</h1>
    </template>

    <div class="space-y-5">
      <div class="flex justify-between items-center">
        <div>
          <p class="text-sm text-slate-500">Kelola periode penggajian dan slip gaji karyawan</p>
        </div>
        <button @click="showGenerate = true" class="bg-violet-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-2 hover:bg-violet-700">
          <PlusIcon class="w-4 h-4" /> Generate Payroll
        </button>
      </div>

      <!-- Payroll Periods Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div
          v-for="period in periods.data"
          :key="period.id"
          class="bg-white rounded-xl border border-slate-200 p-5 hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-3">
            <div>
              <h3 class="font-semibold text-slate-800">{{ period.name }}</h3>
              <p class="text-xs text-slate-400 mt-0.5">📅 Tgl Bayar: {{ period.payment_date ? formatDate(period.payment_date) : 'Akhir Bulan' }} · {{ period.items_count }} karyawan</p>
            </div>
            <span :class="['text-xs px-2.5 py-1 rounded-full font-medium', statusConfig[period.status]?.color]">{{ statusConfig[period.status]?.label }}</span>
          </div>
          <div class="space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="text-slate-500">Total Kotor (Bruto)</span>
              <span class="font-medium text-slate-700">{{ formatCurrency(period.total_gross) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-slate-500">Potongan BPJS & Denda</span>
              <span class="font-medium text-rose-600">({{ formatCurrency(period.total_deduction) }})</span>
            </div>
            <div class="flex justify-between border-t border-slate-100 pt-2">
              <span class="text-slate-600 font-medium">Gaji Bersih (Transfer Akhir Bulan)</span>
              <span class="font-bold text-emerald-700 text-base">{{ formatCurrency(period.total_net) }}</span>
            </div>
          </div>
          <div class="mt-4">
            <Link
              :href="`/payroll/${period.id}`"
              class="w-full flex items-center justify-center gap-2 border border-slate-300 text-slate-700 px-4 py-2 rounded-lg text-sm hover:bg-slate-50"
            >
              <EyeIcon class="w-4 h-4" /> Lihat Detail
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Generate Modal -->
    <Teleport to="body">
      <div v-if="showGenerate" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="showGenerate = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
          <h2 class="text-base font-semibold text-slate-800 mb-4">Generate Periode Payroll</h2>
          <form @submit.prevent="generate" class="space-y-4">
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Bulan</label>
              <select v-model="form.month" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                <option v-for="(name, i) in months" :key="i" :value="i" v-if="i > 0">{{ name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Tahun</label>
              <input v-model="form.year" type="number" min="2020" max="2099" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
            </div>
            <div class="flex gap-3 pt-2">
              <button type="button" @click="showGenerate = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl text-sm">Batal</button>
              <button type="submit" :disabled="form.processing" class="flex-1 bg-violet-600 text-white px-4 py-2.5 rounded-xl text-sm font-medium disabled:opacity-60">
                {{ form.processing ? 'Generating...' : 'Generate' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
