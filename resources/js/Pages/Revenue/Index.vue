<script setup>
import { ref, reactive, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, router } from '@inertiajs/vue3'
import { PlusIcon, FunnelIcon, ArrowPathIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  revenues: Object,
  filters: Object,
  summary: Object,
  serviceUnits: { type: Array, default: () => [] },
})

const showModal = ref(false)
const filters = reactive({ ...props.filters })

const form = useForm({
  transaction_date: new Date().toISOString().slice(0, 10),
  unit: 'outpatient',
  service_unit_id: null,
  poly_name: '',
  polyclinic_id: null,
  payment_method: 'cash',
  patient_name: '',
  patient_number: '',
  service_description: '',
  total_amount: '',
  insurance_claim_number: '',
})

const selectedUnit = computed(() => {
  if (form.service_unit_id) {
    return props.serviceUnits.find(u => u.id === form.service_unit_id)
  }
  return props.serviceUnits.find(u => u.code === form.unit) || props.serviceUnits[0]
})

const availablePolyclinics = computed(() => {
  return selectedUnit.value?.polyclinics || []
})

import { formatCurrency, formatDate } from '@/Utils/formatters'

const unitLabel = { outpatient: 'Rawat Jalan', inpatient: 'Rawat Inap', pharmacy: 'Farmasi', laboratory: 'Laboratorium' }
const paymentLabel = { cash: 'Tunai', transfer: 'Transfer', qris: 'QRIS', bpjs: 'BPJS', insurance: 'Asuransi' }

const statusColor = {
  draft: 'bg-slate-100 text-slate-600',
  posted: 'bg-emerald-100 text-emerald-700',
  void: 'bg-red-100 text-red-700',
}

const applyFilters = () => {
  router.get('/revenue', filters, { preserveState: true, replace: true })
}

const resetFilters = () => {
  Object.assign(filters, { search: '', unit: '', status: '', date_from: '', date_to: '' })
  applyFilters()
}

const submitRevenue = () => {
  if (selectedUnit.value) {
    form.service_unit_id = selectedUnit.value.id
    form.unit = selectedUnit.value.code
  }
  form.post('/revenue', {
    onSuccess: () => {
      showModal.value = false
      form.reset()
    }
  })
}

const postRevenue = (id) => {
  if (confirm('Post transaksi ini? Jurnal akuntansi akan ter-generate otomatis.')) {
    router.post(`/revenue/${id}/post`, {}, { preserveScroll: true })
  }
}

const showDeleteModal = ref(false)
const itemToDelete = ref(null)
const deleteConfirmText = ref('')

const openDeleteModal = (rev) => {
  itemToDelete.value = rev
  deleteConfirmText.value = ''
  showDeleteModal.value = true
}

const confirmDeleteRevenue = () => {
  if (deleteConfirmText.value.trim() !== 'DELETE') return
  if (!itemToDelete.value) return

  router.delete(`/revenue/${itemToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      itemToDelete.value = null
      deleteConfirmText.value = ''
    }
  })
}

// Dynamic preview split based on selected unit
const previewSplit = () => {
  const total = parseFloat(form.total_amount) || 0
  const docPct = (selectedUnit.value?.jasmed_doctor_pct ?? 0) / 100
  const nursePct = (selectedUnit.value?.jasmed_nurse_pct ?? 0) / 100
  const opPct = (selectedUnit.value?.operational_pct ?? 100) / 100
  return {
    doctor: total * docPct,
    nurse: total * nursePct,
    operational: total * opPct,
  }
}
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Manajemen Pendapatan</h1>
    </template>

    <div class="space-y-5">
      <!-- Summary Cards -->
      <div class="grid grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
          <p class="text-xs text-slate-500 uppercase tracking-wide">Total Posted</p>
          <p class="text-xl font-bold text-emerald-600 mt-1">{{ formatCurrency(summary.total_posted) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
          <p class="text-xs text-slate-500 uppercase tracking-wide">Draft (Belum Post)</p>
          <p class="text-xl font-bold text-amber-600 mt-1">{{ formatCurrency(summary.total_draft) }}</p>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="flex flex-wrap gap-3 items-end">
          <input v-model="filters.search" @keyup.enter="applyFilters" type="text" placeholder="Cari referensi/pasien..." class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-48 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" />
          <select v-model="filters.unit" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
            <option value="">Semua Unit</option>
            <option value="outpatient">Rawat Jalan</option>
            <option value="inpatient">Rawat Inap</option>
            <option value="pharmacy">Farmasi</option>
          </select>
          <select v-model="filters.status" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
            <option value="">Semua Status</option>
            <option value="draft">Draft</option>
            <option value="posted">Posted</option>
          </select>
          <input v-model="filters.date_from" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
          <input v-model="filters.date_to" type="date" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
          <button @click="applyFilters" class="bg-slate-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-1.5 hover:bg-slate-800">
            <FunnelIcon class="w-4 h-4" /> Filter
          </button>
          <button @click="resetFilters" class="border border-slate-300 text-slate-600 px-3 py-2 rounded-lg text-sm flex items-center gap-1.5 hover:bg-slate-50">
            <ArrowPathIcon class="w-4 h-4" />
          </button>
          <div class="ml-auto">
            <button @click="showModal = true" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-2 hover:bg-emerald-700 shadow-sm shadow-emerald-200">
              <PlusIcon class="w-4 h-4" /> Catat Pendapatan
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
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">No. Ref</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Tanggal</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Pasien</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Unit</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Pembayaran</th>
                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Total</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="revenues.data.length === 0">
                <td colspan="8" class="text-center py-12 text-slate-400">
                  <div class="flex flex-col items-center gap-2">
                    <svg class="w-12 h-12 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <p class="font-medium">Belum ada data pendapatan</p>
                    <p class="text-xs">Klik "Catat Pendapatan" untuk mulai</p>
                  </div>
                </td>
              </tr>
              <tr v-for="rev in revenues.data" :key="rev.id" class="hover:bg-slate-50 transition-colors">
                <td class="px-4 py-3">
                  <span class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded">{{ rev.reference_number }}</span>
                </td>
                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ formatDate(rev.transaction_date) }}</td>
                <td class="px-4 py-3">
                  <p class="font-medium text-slate-800">{{ rev.patient_name || '-' }}</p>
                  <p class="text-xs text-slate-400">{{ rev.patient_number }}</p>
                </td>
                <td class="px-4 py-3">
                  <div class="flex flex-col gap-0.5">
                    <span class="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded-full font-medium w-fit">{{ unitLabel[rev.unit] }}</span>
                    <span v-if="rev.poly_name" class="text-xs text-slate-500 font-medium pl-1">📍 {{ rev.poly_name }}</span>
                  </div>
                </td>
                <td class="px-4 py-3 text-slate-600">
                  <span class="text-xs">{{ paymentLabel[rev.payment_method] }}</span>
                </td>
                <td class="px-4 py-3 text-right font-semibold text-slate-800">{{ formatCurrency(rev.total_amount) }}</td>
                <td class="px-4 py-3">
                  <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', statusColor[rev.status]]">{{ rev.status }}</span>
                </td>
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-2">
                    <button
                      v-if="rev.status === 'draft'"
                      @click="postRevenue(rev.id)"
                      class="text-xs bg-emerald-600 text-white px-2.5 py-1 rounded-lg hover:bg-emerald-700 font-medium"
                    >Post</button>
                    <button
                      @click="openDeleteModal(rev)"
                      class="text-xs text-red-600 hover:text-red-800 font-medium px-2 py-1 rounded-lg hover:bg-red-50"
                    >Hapus</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="revenues.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-slate-200">
          <p class="text-sm text-slate-500">Menampilkan {{ revenues.from }}–{{ revenues.to }} dari {{ revenues.total }} data</p>
          <div class="flex gap-1">
            <a
              v-for="link in revenues.links"
              :key="link.label"
              :href="link.url"
              v-html="link.label"
              :class="[
                'px-3 py-1 rounded text-sm',
                link.active ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100',
                !link.url ? 'opacity-40 cursor-not-allowed' : ''
              ]"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
          <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-800">Catat Pendapatan Baru</h2>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
          </div>
          <form @submit.prevent="submitRevenue" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Transaksi *</label>
                <input v-model="form.transaction_date" type="date" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
                <p v-if="form.errors.transaction_date" class="text-red-500 text-xs mt-1">{{ form.errors.transaction_date }}</p>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Unit Layanan *</label>
                <select v-model="form.unit" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                  <option v-for="unitItem in serviceUnits" :key="unitItem.id" :value="unitItem.code">
                    {{ unitItem.name }}
                  </option>
                  <option v-if="serviceUnits.length === 0" value="outpatient">Rawat Jalan</option>
                  <option v-if="serviceUnits.length === 0" value="inpatient">Rawat Inap</option>
                  <option v-if="serviceUnits.length === 0" value="pharmacy">Farmasi</option>
                </select>
              </div>
            </div>

            <div v-if="availablePolyclinics.length > 0">
              <label class="block text-xs font-medium text-slate-700 mb-1">Poli Klinik / Sub-Unit</label>
              <select v-model="form.poly_name" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                <option value="">-- Pilih Poli / Sub-Unit --</option>
                <option v-for="poly in availablePolyclinics" :key="poly.id" :value="poly.name">
                  {{ poly.name }}
                </option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Metode Pembayaran *</label>
              <select v-model="form.payment_method" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                <option value="cash">Tunai (Kasir)</option>
                <option value="transfer">Transfer Bank</option>
                <option value="qris">QRIS</option>
                <option value="bpjs">Klaim BPJS</option>
                <option value="insurance">Asuransi Swasta</option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Pasien</label>
                <input v-model="form.patient_name" type="text" placeholder="Opsional" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">No. RM / Kunjungan</label>
                <input v-model="form.patient_number" type="text" placeholder="Opsional" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
              </div>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan Layanan *</label>
              <textarea v-model="form.service_description" required rows="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" placeholder="Konsultasi dokter, tindakan, obat, dll..."></textarea>
              <p v-if="form.errors.service_description" class="text-red-500 text-xs mt-1">{{ form.errors.service_description }}</p>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Total Pembayaran (Rp) *</label>
              <input v-model="form.total_amount" type="number" required min="1000" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" placeholder="0" />
              <p v-if="form.errors.total_amount" class="text-red-500 text-xs mt-1">{{ form.errors.total_amount }}</p>
            </div>

            <!-- Preview Split -->
            <div v-if="form.total_amount > 0" class="bg-slate-50 rounded-xl p-3 text-xs space-y-1">
              <p class="font-semibold text-slate-600 mb-2">Rincian Alokasi Pendapatan:</p>
              <div v-if="previewSplit().doctor > 0" class="flex justify-between">
                <span class="text-slate-500">Jasmed Dokter</span>
                <span class="font-medium text-blue-600">{{ new Intl.NumberFormat('id-ID').format(previewSplit().doctor) }}</span>
              </div>
              <div v-if="previewSplit().nurse > 0" class="flex justify-between">
                <span class="text-slate-500">Jasmed Perawat</span>
                <span class="font-medium text-violet-600">{{ new Intl.NumberFormat('id-ID').format(previewSplit().nurse) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-500">Pendapatan Operasional Klinik (100%)</span>
                <span class="font-medium text-emerald-600">{{ new Intl.NumberFormat('id-ID').format(previewSplit().operational) }}</span>
              </div>
            </div>

            <div v-if="form.payment_method === 'bpjs' || form.payment_method === 'insurance'" class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">No. Klaim Asuransi/BPJS</label>
                <input v-model="form.insurance_claim_number" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
              </div>
            </div>

            <div class="flex gap-3 pt-2">
              <button type="button" @click="showModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-50">Batal</button>
              <button type="submit" :disabled="form.processing" class="flex-1 bg-emerald-600 text-white px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-emerald-700 disabled:opacity-60">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Pendapatan' }}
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
                <h3 class="text-base font-bold text-slate-800">Konfirmasi Hapus Pendapatan</h3>
                <p class="text-xs text-slate-500">Tindakan ini tidak dapat dibatalkan.</p>
              </div>
            </div>

            <div v-if="itemToDelete" class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs space-y-1 text-slate-700">
              <p><span class="text-slate-400">No. Referensi:</span> <strong>{{ itemToDelete.reference_number }}</strong></p>
              <p><span class="text-slate-400">Pasien/Keterangan:</span> {{ itemToDelete.patient_name || itemToDelete.service_description }}</p>
              <p><span class="text-slate-400">Total Pembayaran:</span> <strong class="text-red-600">{{ formatCurrency(itemToDelete.total_amount) }}</strong></p>
              <p v-if="itemToDelete.status === 'posted'" class="text-[11px] text-amber-700 font-semibold mt-1">⚠️ Transaksi ini sudah ter-post. Menghapusnya juga akan menghapus jurnal akuntansi terkait.</p>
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
                @keyup.enter="confirmDeleteRevenue"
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
                @click="confirmDeleteRevenue"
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
