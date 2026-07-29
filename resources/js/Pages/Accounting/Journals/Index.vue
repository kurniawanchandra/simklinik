<script setup>
import { ref, reactive, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { router, Link, useForm } from '@inertiajs/vue3'
import { DocumentTextIcon, PlusIcon, TrashIcon, BanknotesIcon, ArrowDownLeftIcon, BuildingLibraryIcon } from '@heroicons/vue/24/outline'
import { formatCurrency, formatDate } from '@/Utils/formatters'

const props = defineProps({ entries: Object, filters: Object, accounts: Array })
const filters = reactive({ ...props.filters })
const expandedEntry = ref(null)
const showModal = ref(false)

const form = useForm({
  entry_date: new Date().toISOString().slice(0, 10),
  description: '',
  lines: [
    { account_id: '', debit: 0, credit: 0, description: '' },
    { account_id: '', debit: 0, credit: 0, description: '' },
  ]
})

const statusColor = {
  draft: 'bg-slate-100 text-slate-600',
  posted: 'bg-emerald-100 text-emerald-700',
  void: 'bg-red-100 text-red-700',
}

const applyFilters = () => router.get('/accounting/journals', filters, { preserveState: true, replace: true })

const toggleExpand = (id) => {
  expandedEntry.value = expandedEntry.value === id ? null : id
}

// Preset Handlers
const openPriveModal = (paymentType = 'cash') => {
  showModal.value = true
  const priveAcc = (props.accounts || []).find(a => a.code === '3-2001')
  const paymentAccCode = paymentType === 'cash' ? '1-1001' : '1-1002'
  const payAcc = (props.accounts || []).find(a => a.code === paymentAccCode)

  form.description = `Pengambilan Prive Pemilik (${paymentType === 'cash' ? 'Tunai Kas Klinik' : 'Transfer Rekening Bank'})`
  form.lines = [
    { 
      account_id: priveAcc ? priveAcc.id : '', 
      debit: 0, 
      credit: 0, 
      description: 'Prive Pemilik (Pengambilan Pribadi)' 
    },
    { 
      account_id: payAcc ? payAcc.id : '', 
      debit: 0, 
      credit: 0, 
      description: paymentType === 'cash' ? 'Kas Klinik (Tunai)' : 'Bank (Rekening Klinik)' 
    },
  ]
}

const openCapitalModal = (paymentType = 'cash') => {
  showModal.value = true
  const capitalAcc = (props.accounts || []).find(a => a.code === '3-1004') || (props.accounts || []).find(a => a.code === '3-1001')
  const paymentAccCode = paymentType === 'cash' ? '1-1001' : '1-1002'
  const payAcc = (props.accounts || []).find(a => a.code === paymentAccCode)

  form.description = `Setoran Tambahan Modal Pemilik (${paymentType === 'cash' ? 'Tunai Kas Klinik' : 'Transfer Rekening Bank'})`
  form.lines = [
    { 
      account_id: payAcc ? payAcc.id : '', 
      debit: 0, 
      credit: 0, 
      description: paymentType === 'cash' ? 'Penerimaan Kas Klinik (Setoran Modal)' : 'Penerimaan Bank (Setoran Modal)' 
    },
    { 
      account_id: capitalAcc ? capitalAcc.id : '', 
      debit: 0, 
      credit: 0, 
      description: 'Tambahan Modal Pemilik Klinik' 
    },
  ]
}

const openDonationModal = (paymentType = 'cash') => {
  showModal.value = true
  const donationAcc = (props.accounts || []).find(a => a.code === '4-9002') || (props.accounts || []).find(a => a.code === '4-9001')
  const paymentAccCode = paymentType === 'cash' ? '1-1001' : '1-1002'
  const payAcc = (props.accounts || []).find(a => a.code === paymentAccCode)

  form.description = `Penerimaan Donasi & Hibah (${paymentType === 'cash' ? 'Tunai Kas Klinik' : 'Transfer Rekening Bank'})`
  form.lines = [
    { 
      account_id: payAcc ? payAcc.id : '', 
      debit: 0, 
      credit: 0, 
      description: paymentType === 'cash' ? 'Penerimaan Kas Klinik (Donasi)' : 'Penerimaan Bank (Donasi)' 
    },
    { 
      account_id: donationAcc ? donationAcc.id : '', 
      debit: 0, 
      credit: 0, 
      description: 'Pendapatan Donasi & Hibah Klinik' 
    },
  ]
}

const resetManualForm = () => {
  form.description = ''
  form.lines = [
    { account_id: '', debit: 0, credit: 0, description: '' },
    { account_id: '', debit: 0, credit: 0, description: '' },
  ]
}

const addLine = () => {
  form.lines.push({ account_id: '', debit: 0, credit: 0, description: '' })
}

const removeLine = (idx) => {
  if (form.lines.length > 2) form.lines.splice(idx, 1)
}

const totalDebit = computed(() => form.lines.reduce((s, l) => s + Number(l.debit || 0), 0))
const totalCredit = computed(() => form.lines.reduce((s, l) => s + Number(l.credit || 0), 0))
const isBalanced = computed(() => Math.abs(totalDebit.value - totalCredit.value) < 0.01 && totalDebit.value > 0)

const submitJournal = () => {
  form.post('/accounting/journals', {
    onSuccess: () => {
      showModal.value = false
      form.reset()
    }
  })
}
</script>

<template>
  <AppLayout>
    <template #header>
      <div class="flex items-center justify-between gap-3">
        <div>
          <h1 class="text-lg font-semibold text-slate-800">Buku Jurnal Akuntansi</h1>
          <p class="text-xs text-slate-500">Catatan seluruh transaksi keuangan dan jurnal penyesuaian klinik</p>
        </div>
        <div class="flex items-center gap-2">
          <Link href="/accounting/reports/expense-detail" class="border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 px-3.5 py-2 rounded-xl text-xs font-medium flex items-center gap-1.5 shadow-sm transition">
            <DocumentTextIcon class="w-4 h-4 text-slate-500" /> Detail Jurnal Biaya
          </Link>
          <button @click="showModal = true" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-2 shadow-sm transition">
            <PlusIcon class="w-4 h-4" /> + Buat Jurnal Baru
          </button>
        </div>
      </div>
    </template>

    <div class="space-y-5">
      <!-- Filters -->
      <div class="bg-white rounded-xl border border-slate-200 p-4 flex gap-3 items-end flex-wrap">
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Status</label>
          <select v-model="filters.status" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="posted">Posted</option>
            <option value="draft">Draft</option>
            <option value="void">Void</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Dari Tanggal</label>
          <input v-model="filters.date_from" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Sampai Tanggal</label>
          <input v-model="filters.date_to" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm" />
        </div>
        <button @click="applyFilters" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition">Filter</button>
      </div>

      <!-- Journal Entries Table -->
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase w-6"></th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">No. Jurnal</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Tanggal</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Keterangan</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Sumber</th>
              <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Total Debit</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Status</th>
            </tr>
          </thead>
          <tbody>
            <template v-for="entry in entries.data" :key="entry.id">
              <tr @click="toggleExpand(entry.id)" class="border-b border-slate-100 hover:bg-slate-50 cursor-pointer">
                <td class="px-4 py-3 text-slate-400 text-xs">{{ expandedEntry === entry.id ? '▼' : '▶' }}</td>
                <td class="px-4 py-3"><span class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ entry.reference_number }}</span></td>
                <td class="px-4 py-3 text-slate-600">{{ formatDate(entry.entry_date) }}</td>
                <td class="px-4 py-3 text-slate-700 max-w-xs truncate font-medium">{{ entry.description }}</td>
                <td class="px-4 py-3"><span class="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded border border-blue-200 font-medium">{{ entry.source_type }}</span></td>
                <td class="px-4 py-3 text-right font-bold text-slate-800">{{ formatCurrency(entry.lines?.reduce((s,l) => s + l.debit, 0)) }}</td>
                <td class="px-4 py-3"><span :class="['text-xs px-2.5 py-0.5 rounded-full font-semibold', statusColor[entry.status]]">{{ entry.status }}</span></td>
              </tr>
              <!-- Expandable detail rows -->
              <tr v-if="expandedEntry === entry.id">
                <td colspan="7" class="bg-slate-50 px-8 pb-4 pt-2">
                  <table class="w-full text-xs border border-slate-200 rounded-lg overflow-hidden bg-white shadow-sm">
                    <thead class="bg-slate-100 text-slate-600 font-semibold uppercase text-[10px]">
                      <tr>
                        <th class="text-left px-3 py-2">Akun (COA)</th>
                        <th class="text-left px-3 py-2">Keterangan Detail</th>
                        <th class="text-right px-3 py-2">Debit</th>
                        <th class="text-right px-3 py-2">Kredit</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="line in entry.lines" :key="line.id" class="border-t border-slate-200">
                        <td class="px-3 py-2">
                          <span class="font-mono font-bold text-slate-500 mr-2">{{ line.account?.code }}</span>
                          <span class="font-medium text-slate-800">{{ line.account?.name }}</span>
                        </td>
                        <td class="px-3 py-2 text-slate-600">{{ line.description }}</td>
                        <td class="px-3 py-2 text-right font-bold text-blue-700">{{ line.debit > 0 ? formatCurrency(line.debit) : '' }}</td>
                        <td class="px-3 py-2 text-right font-bold text-rose-700">{{ line.credit > 0 ? formatCurrency(line.credit) : '' }}</td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
            </template>
            <tr v-if="entries.data.length === 0">
              <td colspan="7" class="text-center py-12 text-slate-400">Belum ada entri jurnal. Klik "+ Buat Jurnal Baru" untuk menambahkan transaksi.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Form Input Jurnal / Preset Special -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="showModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-6 overflow-y-auto max-h-[90vh]">
          <div class="flex items-center justify-between border-b pb-3 mb-3">
            <div>
              <h2 class="text-base font-bold text-slate-800">Form Jurnal Akuntansi</h2>
              <p class="text-xs text-slate-500">Pilih preset transaksi cepat atau isi entri jurnal manual</p>
            </div>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-base px-2">✕</button>
          </div>

          <!-- Clean Segment Controller for Presets -->
          <div class="bg-slate-100 p-1 rounded-xl flex gap-1 text-xs font-medium mb-4">
            <button type="button" @click="resetManualForm" class="flex-1 py-1.5 px-2 rounded-lg transition hover:bg-white text-slate-700">
              📝 Jurnal Umum
            </button>
            <button type="button" @click="openCapitalModal('cash')" class="flex-1 py-1.5 px-2 rounded-lg transition hover:bg-white text-teal-800 font-semibold">
              🏦 Setor Modal
            </button>
            <button type="button" @click="openDonationModal('cash')" class="flex-1 py-1.5 px-2 rounded-lg transition hover:bg-white text-purple-800 font-semibold">
              🎁 Terima Donasi
            </button>
            <button type="button" @click="openPriveModal('cash')" class="flex-1 py-1.5 px-2 rounded-lg transition hover:bg-white text-amber-800 font-semibold">
              💸 Prive Pemilik
            </button>
          </div>

          <form @submit.prevent="submitJournal" class="space-y-4 text-xs">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
              <div>
                <label class="block font-medium text-slate-700 mb-1">Tanggal Transaksi *</label>
                <input v-model="form.entry_date" type="date" required class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500" />
              </div>
              <div class="md:col-span-2">
                <label class="block font-medium text-slate-700 mb-1">Keterangan Transaksi *</label>
                <input v-model="form.description" type="text" required placeholder="Contoh: Setoran Tambahan Modal Pemilik..." class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500" />
              </div>
            </div>

            <!-- Detail Lines -->
            <div class="space-y-2 pt-2">
              <div class="flex items-center justify-between">
                <h3 class="font-bold text-slate-800">Detail Baris Jurnal (Debit & Kredit)</h3>
                <button type="button" @click="addLine" class="text-emerald-600 font-semibold hover:underline flex items-center gap-1 text-xs">
                  <PlusIcon class="w-3.5 h-3.5" /> Tambah Baris
                </button>
              </div>

              <div v-for="(line, idx) in form.lines" :key="idx" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                  <div class="md:col-span-5">
                    <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Akun (COA) *</label>
                    <select v-model="line.account_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-emerald-500">
                      <option value="">-- Pilih Akun --</option>
                      <option v-for="acc in accounts" :key="acc.id" :value="acc.id">
                        {{ acc.code }} - {{ acc.name }} ({{ acc.normal_balance }})
                      </option>
                    </select>
                  </div>
                  <div class="md:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Debit (Rp)</label>
                    <input v-model.number="line.debit" type="number" min="0" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-emerald-500" />
                  </div>
                  <div class="md:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Kredit (Rp)</label>
                    <input v-model.number="line.credit" type="number" min="0" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-emerald-500" />
                  </div>
                  <div class="md:col-span-1 text-right pt-4">
                    <button type="button" @click="removeLine(idx)" :disabled="form.lines.length <= 2" class="text-rose-500 hover:text-rose-700 disabled:opacity-30">
                      <TrashIcon class="w-4 h-4" />
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Balance Summary -->
            <div class="bg-slate-900 text-white rounded-xl p-3 flex flex-wrap items-center justify-between text-xs font-semibold">
              <div class="flex items-center gap-4">
                <span>Total Debit: <strong class="text-emerald-400">{{ formatCurrency(totalDebit) }}</strong></span>
                <span>Total Kredit: <strong class="text-emerald-400">{{ formatCurrency(totalCredit) }}</strong></span>
              </div>
              <div>
                <span :class="['px-2.5 py-1 rounded-full text-[11px]', isBalanced ? 'bg-emerald-500 text-white font-bold' : 'bg-red-500 text-white font-bold']">
                  {{ isBalanced ? '✓ Jurnal Balance' : '⚠ Belum Seimbang' }}
                </span>
              </div>
            </div>

            <div class="flex gap-3 pt-2">
              <button type="button" @click="showModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl">Batal</button>
              <button type="submit" :disabled="form.processing || !isBalanced" class="flex-1 bg-emerald-600 text-white px-4 py-2.5 rounded-xl font-bold hover:bg-emerald-700 disabled:opacity-50">
                {{ form.processing ? 'Menyimpan...' : 'Simpan & Post Jurnal' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>

