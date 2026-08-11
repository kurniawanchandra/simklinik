<script setup>
import { ref, reactive, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { router, Link, useForm } from '@inertiajs/vue3'
import { DocumentTextIcon, PlusIcon, TrashIcon, PencilSquareIcon, ExclamationTriangleIcon, BanknotesIcon, ArrowDownLeftIcon, BuildingLibraryIcon } from '@heroicons/vue/24/outline'
import { formatCurrency, formatDate } from '@/Utils/formatters'

const props = defineProps({ entries: Object, filters: Object, accounts: Array })
const filters = reactive({ ...props.filters })
const expandedEntry = ref(null)
const showModal = ref(false)
const editingEntry = ref(null)

const showDeleteModal = ref(false)
const deletingEntry = ref(null)
const deleteConfirmText = ref('')
const deleteProcessing = ref(false)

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
const resetFilters = () => {
  Object.assign(filters, { search: '', status: '', source_type: '', date_from: '', date_to: '' })
  applyFilters()
}

const toggleExpand = (id) => {
  expandedEntry.value = expandedEntry.value === id ? null : id
}

const openCreateModal = () => {
  editingEntry.value = null
  showModal.value = true
  form.reset()
  form.entry_date = new Date().toISOString().slice(0, 10)
  form.lines = [
    { account_id: '', debit: 0, credit: 0, description: '' },
    { account_id: '', debit: 0, credit: 0, description: '' },
  ]
}

const openEditModal = (entry) => {
  editingEntry.value = entry
  showModal.value = true
  form.entry_date = entry.entry_date ? String(entry.entry_date).slice(0, 10) : new Date().toISOString().slice(0, 10)
  form.description = entry.description || ''
  form.lines = (entry.lines || []).map(l => ({
    account_id: l.chart_of_account_id || l.account_id || '',
    debit: l.debit || 0,
    credit: l.credit || 0,
    description: l.description || ''
  }))
}

const openDeleteModal = (entry) => {
  deletingEntry.value = entry
  deleteConfirmText.value = ''
  showDeleteModal.value = true
}

const isDeleteConfirmValid = computed(() => deleteConfirmText.value.trim().toUpperCase() === 'DELETE')

const executeDelete = () => {
  if (!isDeleteConfirmValid.value || !deletingEntry.value) return
  deleteProcessing.value = true
  router.delete(`/accounting/journals/${deletingEntry.value.id}`, {
    onSuccess: () => {
      showDeleteModal.value = false
      if (expandedEntry.value === deletingEntry.value?.id) {
        expandedEntry.value = null
      }
      deletingEntry.value = null
      deleteConfirmText.value = ''
      deleteProcessing.value = false
    },
    onError: () => {
      deleteProcessing.value = false
    }
  })
}

// Preset Handlers
const openPriveModal = (paymentType = 'cash') => {
  editingEntry.value = null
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
  editingEntry.value = null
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
  editingEntry.value = null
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
  editingEntry.value = null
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
  if (editingEntry.value) {
    form.put(`/accounting/journals/${editingEntry.value.id}`, {
      onSuccess: () => {
        showModal.value = false
        form.reset()
        editingEntry.value = null
      }
    })
  } else {
    form.post('/accounting/journals', {
      onSuccess: () => {
        showModal.value = false
        form.reset()
      }
    })
  }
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
          <button @click="openCreateModal" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-2 shadow-sm transition">
            <PlusIcon class="w-4 h-4" /> + Buat Jurnal Baru
          </button>
        </div>
      </div>
    </template>

    <div class="space-y-5">
      <!-- Filters -->
      <div class="bg-white rounded-xl border border-slate-200 p-4 flex gap-3 items-end flex-wrap">
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Cari Transaksi / Akun</label>
          <input
            v-model="filters.search"
            @keyup.enter="applyFilters"
            type="text"
            placeholder="No. Jurnal, Keterangan, Akun..."
            class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-60 focus:ring-2 focus:ring-emerald-500"
          />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Sumber Jurnal</label>
          <select v-model="filters.source_type" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
            <option value="">Semua Sumber</option>
            <option value="Revenue">Pendapatan (Revenue)</option>
            <option value="Expense">Pengeluaran (Expense)</option>
            <option value="Payroll">Penggajian (Payroll)</option>
            <option value="Capital">Setoran Modal (Capital)</option>
            <option value="Manual">Jurnal Manual</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Status</label>
          <select v-model="filters.status" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
            <option value="">Semua Status</option>
            <option value="posted">Posted</option>
            <option value="draft">Draft</option>
            <option value="void">Void</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Dari Tanggal</label>
          <input v-model="filters.date_from" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Sampai Tanggal</label>
          <input v-model="filters.date_to" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
        </div>
        <button @click="applyFilters" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition">Filter</button>
        <button @click="resetFilters" class="border border-slate-300 hover:bg-slate-100 text-slate-600 px-3 py-2 rounded-lg text-sm font-medium transition">Reset</button>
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
              <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase w-24">Aksi</th>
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
                <td class="px-4 py-3 text-center" @click.stop>
                  <div class="flex items-center justify-center gap-1">
                    <button @click.stop="openEditModal(entry)" class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-lg transition" title="Edit Jurnal">
                      <PencilSquareIcon class="w-4 h-4" />
                    </button>
                    <button @click.stop="openDeleteModal(entry)" class="p-1.5 text-rose-600 hover:text-rose-800 hover:bg-rose-50 rounded-lg transition" title="Hapus Jurnal (Ketik DELETE)">
                      <TrashIcon class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>
              <!-- Expandable detail rows -->
              <tr v-if="expandedEntry === entry.id">
                <td colspan="8" class="bg-slate-50 px-8 pb-4 pt-3">
                  <div class="flex items-center justify-between mb-2">
                    <span class="font-bold text-slate-700 text-xs">Detail Baris Jurnal #{{ entry.reference_number }}</span>
                    <div class="flex items-center gap-2">
                      <button @click="openEditModal(entry)" class="bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 px-3 py-1 rounded-lg text-xs font-semibold flex items-center gap-1 transition">
                        <PencilSquareIcon class="w-3.5 h-3.5" /> Edit Jurnal
                      </button>
                      <button @click="openDeleteModal(entry)" class="bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 px-3 py-1 rounded-lg text-xs font-semibold flex items-center gap-1 transition">
                        <TrashIcon class="w-3.5 h-3.5" /> Hapus Jurnal
                      </button>
                    </div>
                  </div>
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
              <td colspan="8" class="text-center py-12 text-slate-400">Belum ada entri jurnal. Klik "+ Buat Jurnal Baru" untuk menambahkan transaksi.</td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination Navigation Bar -->
        <div v-if="entries.last_page > 1" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-200 bg-slate-50">
          <p class="text-xs text-slate-500">
            Menampilkan <span class="font-bold text-slate-800">{{ entries.from || 0 }}</span>–<span class="font-bold text-slate-800">{{ entries.to || 0 }}</span> dari <span class="font-bold text-slate-800">{{ entries.total }}</span> entri jurnal
          </p>
          <div class="flex items-center gap-1 overflow-x-auto">
            <Link
              v-for="(link, i) in entries.links"
              :key="i"
              :href="link.url || '#'"
              v-html="link.label"
              :class="[
                'px-3 py-1 rounded-lg text-xs font-medium transition',
                link.active ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100',
                !link.url ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''
              ]"
              preserve-scroll
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Form Input / Edit Jurnal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="showModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-6 overflow-y-auto max-h-[90vh]">
          <div class="flex items-center justify-between border-b pb-3 mb-3">
            <div>
              <h2 class="text-base font-bold text-slate-800">
                {{ editingEntry ? `Edit Jurnal #${editingEntry.reference_number}` : 'Form Jurnal Akuntansi Baru' }}
              </h2>
              <p class="text-xs text-slate-500">
                {{ editingEntry ? 'Perbarui tanggal, keterangan, atau detail baris jurnal' : 'Pilih preset transaksi cepat atau isi entri jurnal manual' }}
              </p>
            </div>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-base px-2">✕</button>
          </div>

          <!-- Clean Segment Controller for Presets (Only if creating) -->
          <div v-if="!editingEntry" class="bg-slate-100 p-1 rounded-xl flex gap-1 text-xs font-medium mb-4">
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
                {{ form.processing ? 'Menyimpan...' : (editingEntry ? 'Simpan Perubahan Jurnal' : 'Simpan & Post Jurnal') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Modal Konfirmasi Hapus Jurnal dengan Ketik DELETE -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="showDeleteModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
          <div class="flex items-center justify-between border-b pb-3">
            <div class="flex items-center gap-2 text-rose-600">
              <ExclamationTriangleIcon class="w-6 h-6" />
              <h2 class="text-base font-bold">Konfirmasi Hapus Jurnal</h2>
            </div>
            <button @click="showDeleteModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-base px-2">✕</button>
          </div>

          <div class="text-xs text-slate-600 space-y-3">
            <p>
              Anda akan menghapus entri jurnal <strong class="font-mono text-slate-800 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">{{ deletingEntry?.reference_number }}</strong>:
              <span class="font-medium text-slate-800">"{{ deletingEntry?.description }}"</span>.
            </p>
            <div class="bg-rose-50 border border-rose-200 rounded-xl p-3 text-rose-800 text-[11px] leading-relaxed">
              ⚠️ <strong>Peringatan Keamanan Transaksi:</strong> Tindakan ini akan menghapus entri jurnal dari sistem. Seluruh laporan keuangan akan dikalkulasi ulang tanpa entri ini.
            </div>
            <div class="space-y-1.5 pt-1">
              <label class="block font-medium text-slate-700">
                Silakan ketik kata <strong class="text-rose-600 uppercase">DELETE</strong> untuk mengonfirmasi penghapusan:
              </label>
              <input
                v-model="deleteConfirmText"
                type="text"
                placeholder="Ketik DELETE di sini..."
                class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm uppercase tracking-wider font-mono focus:ring-2 focus:ring-rose-500 font-bold"
                @keyup.enter="executeDelete"
              />
            </div>
          </div>

          <div class="flex gap-3 pt-2 text-xs font-medium">
            <button type="button" @click="showDeleteModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl hover:bg-slate-50 transition">
              Batal
            </button>
            <button
              type="button"
              @click="executeDelete"
              :disabled="!isDeleteConfirmValid || deleteProcessing"
              class="flex-1 bg-rose-600 text-white px-4 py-2.5 rounded-xl font-bold hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed shadow-sm transition flex items-center justify-center gap-1.5"
            >
              <TrashIcon class="w-4 h-4" />
              {{ deleteProcessing ? 'Menghapus...' : 'Hapus Jurnal' }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
