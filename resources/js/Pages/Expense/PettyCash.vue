<script setup>
import { ref, reactive } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, router } from '@inertiajs/vue3'
import { PlusIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  pettyCashRequests: Object,
  filters: Object,
  accounts: Array,
  canApprove: Boolean,
})

const showModal = ref(false)
const rejectModal = ref({ show: false, id: null })
const rejectNotes = ref('')

const form = useForm({ purpose: '', category: 'operational', chart_of_account_id: '', amount: '' })
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0)
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-'
const formatDateTime = (d) => d ? new Date(d).toLocaleString('id-ID') : '-'

const statusConfig = {
  pending: { color: 'bg-amber-100 text-amber-700', label: 'Menunggu Persetujuan' },
  approved: { color: 'bg-blue-100 text-blue-700', label: 'Disetujui' },
  rejected: { color: 'bg-red-100 text-red-700', label: 'Ditolak' },
  disbursed: { color: 'bg-emerald-100 text-emerald-700', label: 'Dicairkan' },
}

const submitRequest = () => {
  form.post('/petty-cash', { onSuccess: () => { showModal.value = false; form.reset() } })
}

const approve = (id) => {
  if (confirm('Setujui pengajuan kas kecil ini?')) {
    router.post(`/petty-cash/${id}/approve`, {}, { preserveScroll: true })
  }
}

const openReject = (id) => { rejectModal.value = { show: true, id }; rejectNotes.value = '' }

const confirmReject = () => {
  if (!rejectNotes.value.trim()) return alert('Mohon isi alasan penolakan.')
  router.post(`/petty-cash/${rejectModal.value.id}/reject`, { notes: rejectNotes.value }, {
    preserveScroll: true,
    onSuccess: () => { rejectModal.value = { show: false, id: null } }
  })
}

const disburse = (id) => {
  if (confirm('Cairkan kas kecil ini? Jurnal pengeluaran akan ter-generate.')) {
    router.post(`/petty-cash/${id}/disburse`, {}, { preserveScroll: true })
  }
}
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Kas Kecil (Petty Cash)</h1>
    </template>

    <div class="space-y-5">
      <!-- Header actions -->
      <div class="flex justify-between items-center">
        <div class="flex gap-2">
          <button v-for="(conf, status) in statusConfig" :key="status"
            @click="router.get('/petty-cash', { status }, { preserveState: true })"
            :class="['text-xs px-3 py-1.5 rounded-full border font-medium transition-all', conf.color]"
          >
            {{ conf.label }}
          </button>
        </div>
        <button disabled class="bg-slate-200 text-slate-400 px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-2 cursor-not-allowed border border-slate-300 shadow-none" title="Fitur Pengajuan Kas Kecil Dinonaktifkan">
          <PlusIcon class="w-4 h-4" /> Ajukan Kas Kecil (Nonaktif)
        </button>
      </div>

      <!-- Workflow Guide -->
      <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
        <p class="text-xs font-semibold text-amber-800 mb-2">📋 Alur Pengajuan Kas Kecil</p>
        <div class="flex items-center gap-2 text-xs text-amber-700">
          <span class="bg-white px-2 py-1 rounded-lg border border-amber-200 font-medium">1. Pengajuan</span>
          <span>→</span>
          <span class="bg-white px-2 py-1 rounded-lg border border-amber-200 font-medium">2. Review Manager</span>
          <span>→</span>
          <span class="bg-white px-2 py-1 rounded-lg border border-amber-200 font-medium">3. Pencairan Kasir</span>
          <span>→</span>
          <span class="bg-white px-2 py-1 rounded-lg border border-amber-200 font-medium">4. Jurnal Otomatis</span>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">No. Ref</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Tanggal</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Pengaju</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Keperluan & Akun</th>
              <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Jumlah</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Status</th>
              <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="pettyCashRequests.data.length === 0">
              <td colspan="7" class="text-center py-12 text-slate-400">Belum ada pengajuan kas kecil.</td>
            </tr>
            <tr v-for="req in pettyCashRequests.data" :key="req.id" class="hover:bg-slate-50">
              <td class="px-4 py-3"><span class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded">{{ req.reference_number }}</span></td>
              <td class="px-4 py-3 text-slate-600">{{ formatDate(req.request_date) }}</td>
              <td class="px-4 py-3 font-medium text-slate-800">{{ req.requested_by?.name }}</td>
              <td class="px-4 py-3">
                <p class="text-slate-800 font-medium">{{ req.purpose }}</p>
                <p v-if="req.account" class="text-xs text-emerald-700 font-semibold mt-0.5">
                  📌 {{ req.account.code }} - {{ req.account.name }}
                </p>
                <p v-else-if="req.category" class="text-xs text-slate-500 mt-0.5">
                  🏷️ Kategori: {{ req.category }}
                </p>
                <p v-if="req.review_notes" class="text-xs text-red-500 mt-1">📝 {{ req.review_notes }}</p>
              </td>
              <td class="px-4 py-3 text-right font-semibold text-slate-800">{{ formatCurrency(req.amount) }}</td>
              <td class="px-4 py-3">
                <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', statusConfig[req.status]?.color]">{{ statusConfig[req.status]?.label }}</span>
              </td>
              <td class="px-4 py-3 text-center">
                <div class="flex items-center justify-center gap-2">
                  <template v-if="req.status === 'pending' && canApprove">
                    <button @click="approve(req.id)" class="text-xs bg-blue-600 text-white px-2.5 py-1 rounded-lg hover:bg-blue-700">Setujui</button>
                    <button @click="openReject(req.id)" class="text-xs text-red-500 border border-red-200 px-2.5 py-1 rounded-lg hover:bg-red-50">Tolak</button>
                  </template>
                  <button v-if="req.status === 'approved'" @click="disburse(req.id)" class="text-xs bg-emerald-600 text-white px-2.5 py-1 rounded-lg hover:bg-emerald-700">Cairkan</button>
                  <span v-if="['rejected','disbursed'].includes(req.status)" class="text-xs text-slate-400">—</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Submit Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="showModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
          <h2 class="text-base font-semibold text-slate-800 mb-4">Ajukan Kas Kecil</h2>
          <form @submit.prevent="submitRequest" class="space-y-4">
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Keperluan *</label>
              <textarea v-model="form.purpose" required rows="3" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="Jelaskan keperluan penggunaan kas kecil..."></textarea>
              <p v-if="form.errors.purpose" class="text-red-500 text-xs mt-1">{{ form.errors.purpose }}</p>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Akun Biaya (Chart of Account)</label>
              <select v-model="form.chart_of_account_id" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500">
                <option value="">-- Auto (Sesuaikan Kategori / Biaya Lain) --</option>
                <option v-for="acc in accounts" :key="acc.id" :value="acc.id">
                  {{ acc.code }} - {{ acc.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Kategori Pengeluaran</label>
              <select v-model="form.category" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500">
                <option value="operational">Operasional (Kebersihan, ATK, Dll)</option>
                <option value="bmhp">BMHP (Bahan Medis Habis Pakai)</option>
                <option value="medicine">Obat-obatan</option>
                <option value="maintenance">Pemeliharaan & Maintenance</option>
                <option value="other">Lain-lain</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Jumlah (Rp) *</label>
              <input v-model="form.amount" type="number" required min="1000" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
              <p v-if="form.errors.amount" class="text-red-500 text-xs mt-1">{{ form.errors.amount }}</p>
            </div>
            <div class="flex gap-3 pt-2">
              <button type="button" @click="showModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl text-sm">Batal</button>
              <button type="submit" :disabled="form.processing" class="flex-1 bg-amber-500 text-white px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-amber-600 disabled:opacity-60">
                {{ form.processing ? 'Mengajukan...' : 'Submit Pengajuan' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Reject Modal -->
    <Teleport to="body">
      <div v-if="rejectModal.show" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="rejectModal.show = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
          <h2 class="text-base font-semibold text-slate-800 mb-4">Tolak Pengajuan</h2>
          <label class="block text-xs font-medium text-slate-700 mb-2">Alasan Penolakan *</label>
          <textarea v-model="rejectNotes" rows="3" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="Jelaskan alasan penolakan..."></textarea>
          <div class="flex gap-3 mt-4">
            <button @click="rejectModal.show = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2 rounded-xl text-sm">Batal</button>
            <button @click="confirmReject" class="flex-1 bg-red-600 text-white px-4 py-2 rounded-xl text-sm font-medium">Konfirmasi Tolak</button>
          </div>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
