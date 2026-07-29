<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon,
  PencilIcon,
  TrashIcon,
  BuildingOfficeIcon,
  ChartBarIcon,
  MagnifyingGlassIcon,
  TagIcon,
  CheckCircleIcon,
  XCircleIcon
} from '@heroicons/vue/24/outline'

const props = defineProps({ serviceUnits: Array })

const showUnitModal = ref(false)
const showPolyModal = ref(false)
const selectedUnitForPoly = ref(null)
const editingUnit = ref(null)
const editingPoly = ref(null)
const polySearch = ref('')

const unitForm = useForm({
  name: '',
  jasmed_doctor_pct: 15,
  jasmed_nurse_pct: 5,
  operational_pct: 80,
  is_active: true,
})

const polyForm = useForm({
  name: '',
  is_active: true,
  service_unit_id: '',
})

// Flatten list of all polyclinics for tabular view & search
const allPolyclinics = computed(() => {
  const list = []
  ;(props.serviceUnits || []).forEach(unit => {
    ;(unit.polyclinics || []).forEach(poly => {
      list.push({
        ...poly,
        unit_id: unit.id,
        unit_name: unit.name,
        unit_code: unit.code,
      })
    })
  })
  return list
})

const filteredPolyclinics = computed(() => {
  if (!polySearch.value) return allPolyclinics.value
  const q = polySearch.value.toLowerCase()
  return allPolyclinics.value.filter(
    p => p.name.toLowerCase().includes(q) || p.unit_name.toLowerCase().includes(q)
  )
})

const openCreateUnit = () => {
  editingUnit.value = null
  unitForm.reset()
  showUnitModal.value = true
}

const openEditUnit = (unit) => {
  editingUnit.value = unit
  unitForm.name = unit.name
  unitForm.jasmed_doctor_pct = unit.jasmed_doctor_pct
  unitForm.jasmed_nurse_pct = unit.jasmed_nurse_pct
  unitForm.operational_pct = unit.operational_pct
  unitForm.is_active = unit.is_active
  showUnitModal.value = true
}

const submitUnit = () => {
  if (editingUnit.value) {
    unitForm.put(`/master/service-units/${editingUnit.value.id}`, {
      onSuccess: () => { showUnitModal.value = false; unitForm.reset() }
    })
  } else {
    unitForm.post('/master/service-units', {
      onSuccess: () => { showUnitModal.value = false; unitForm.reset() }
    })
  }
}

const openAddPoly = (unit = null) => {
  selectedUnitForPoly.value = unit
  editingPoly.value = null
  polyForm.reset()
  polyForm.name = ''
  polyForm.is_active = true
  polyForm.service_unit_id = unit ? unit.id : (props.serviceUnits[0]?.id || '')
  showPolyModal.value = true
}

const openEditPoly = (poly, unit = null) => {
  editingPoly.value = poly
  selectedUnitForPoly.value = unit
  polyForm.name = poly.name
  polyForm.is_active = poly.is_active !== undefined ? poly.is_active : true
  polyForm.service_unit_id = poly.service_unit_id || (unit ? unit.id : '')
  showPolyModal.value = true
}

const submitPoly = () => {
  if (editingPoly.value) {
    polyForm.put(`/master/polyclinics/${editingPoly.value.id}`, {
      onSuccess: () => {
        showPolyModal.value = false
        polyForm.reset()
        editingPoly.value = null
      }
    })
  } else {
    const unitId = polyForm.service_unit_id || selectedUnitForPoly.value?.id
    if (!unitId) return
    polyForm.post(`/master/service-units/${unitId}/poly`, {
      onSuccess: () => {
        showPolyModal.value = false
        polyForm.reset()
      }
    })
  }
}

const deletePoly = (poly) => {
  const polyName = poly.name || 'Poli Klinik ini'
  if (confirm(`Apakah Anda yakin ingin menghapus Poli Klinik "${polyName}"?`)) {
    router.delete(`/master/polyclinics/${poly.id}`, { preserveScroll: true })
  }
}
</script>

<template>
  <AppLayout>
    <template #header>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 class="text-lg font-bold text-slate-800">Master Unit Layanan & Poli Klinik</h1>
          <p class="text-xs text-slate-500">Kelola daftar Unit Layanan, Poli Klinik (Tambah, Edit, Hapus), dan pembagian Jasmed</p>
        </div>
        <div class="flex items-center gap-2">
          <Link href="/accounting/reports/unit-poly-analytics" class="bg-slate-800 text-white px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 hover:bg-slate-900 shadow-sm">
            <ChartBarIcon class="w-4 h-4 text-emerald-400" /> Lihat Grafik Analytics
          </Link>
          <button @click="openCreateUnit" class="bg-emerald-600 text-white px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 hover:bg-emerald-700 shadow-sm shadow-emerald-200">
            <PlusIcon class="w-4 h-4" /> Tambah Unit Layanan
          </button>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Unit Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div
          v-for="unit in serviceUnits"
          :key="unit.id"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4 hover:border-emerald-300 transition-colors"
        >
          <!-- Header -->
          <div class="flex items-start justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center shadow-xs">
                <BuildingOfficeIcon class="w-5 h-5" />
              </div>
              <div>
                <h2 class="font-bold text-slate-800 text-base">{{ unit.name }}</h2>
                <span class="text-xs font-mono bg-slate-100 px-2 py-0.5 rounded text-slate-500">{{ unit.code }}</span>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <span :class="['text-xs px-2.5 py-0.5 rounded-full font-medium', unit.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400']">
                {{ unit.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
              <button @click="openEditUnit(unit)" title="Edit Unit Layanan" class="text-blue-500 hover:text-blue-700 p-1.5 rounded-lg hover:bg-blue-50 transition-colors">
                <PencilIcon class="w-4 h-4" />
              </button>
            </div>
          </div>

          <!-- Split Jasmed Info -->
          <div class="bg-slate-50 rounded-xl p-3 grid grid-cols-3 gap-2 text-center text-xs">
            <div>
              <p class="text-slate-400">Jasmed Dokter</p>
              <p class="font-bold text-blue-600 text-sm mt-0.5">{{ unit.jasmed_doctor_pct }}%</p>
            </div>
            <div>
              <p class="text-slate-400">Jasmed Perawat</p>
              <p class="font-bold text-violet-600 text-sm mt-0.5">{{ unit.jasmed_nurse_pct }}%</p>
            </div>
            <div>
              <p class="text-slate-400">Operasional Klinik</p>
              <p class="font-bold text-emerald-600 text-sm mt-0.5">{{ unit.operational_pct }}%</p>
            </div>
          </div>

          <!-- Polyclinics Badges List with Edit & Delete Actions -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-slate-600">Daftar Poli Klinik ({{ unit.polyclinics?.length || 0 }})</span>
              <button @click="openAddPoly(unit)" class="text-xs text-emerald-600 hover:text-emerald-700 font-bold flex items-center gap-1">
                <PlusIcon class="w-3.5 h-3.5" /> Tambah Poli
              </button>
            </div>

            <div class="flex flex-wrap gap-2">
              <div
                v-for="poly in unit.polyclinics"
                :key="poly.id"
                class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200/80 text-slate-800 px-3 py-1.5 rounded-xl text-xs font-medium border border-slate-200/60 transition-all group"
              >
                <span>📍 {{ poly.name }}</span>
                <!-- Action Buttons: Edit & Delete -->
                <div class="flex items-center gap-1 ml-1 border-l border-slate-300 pl-1.5">
                  <button
                    @click.stop="openEditPoly(poly, unit)"
                    title="Edit Poli Klinik"
                    class="text-slate-400 hover:text-blue-600 p-0.5 rounded transition-colors"
                  >
                    <PencilIcon class="w-3.5 h-3.5" />
                  </button>
                  <button
                    @click.stop="deletePoly(poly)"
                    title="Hapus Poli Klinik"
                    class="text-slate-400 hover:text-red-600 p-0.5 rounded transition-colors"
                  >
                    <TrashIcon class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
              <span v-if="!unit.polyclinics || unit.polyclinics.length === 0" class="text-xs text-slate-400 italic">Belum ada poli khusus pada unit ini.</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Unit -->
    <Teleport to="body">
      <div v-if="showUnitModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showUnitModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
          <h2 class="text-base font-bold text-slate-800 mb-4">{{ editingUnit ? 'Edit Unit Layanan' : 'Tambah Unit Layanan' }}</h2>
          <form @submit.prevent="submitUnit" class="space-y-4">
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Nama Unit Layanan *</label>
              <input v-model="unitForm.name" type="text" required placeholder="mis. Rawat Jalan, Laboratorium..." class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
            </div>

            <div class="border-t border-slate-100 pt-3">
              <p class="text-xs font-semibold text-slate-600 mb-2">Persentase Auto-Split Revenue (%)</p>
              <div class="grid grid-cols-3 gap-3">
                <div>
                  <label class="block text-xs text-slate-500 mb-1">Dokter (%)</label>
                  <input v-model="unitForm.jasmed_doctor_pct" type="number" step="0.1" min="0" max="100" class="w-full border border-slate-300 rounded-xl px-2 py-1.5 text-sm" />
                </div>
                <div>
                  <label class="block text-xs text-slate-500 mb-1">Perawat (%)</label>
                  <input v-model="unitForm.jasmed_nurse_pct" type="number" step="0.1" min="0" max="100" class="w-full border border-slate-300 rounded-xl px-2 py-1.5 text-sm" />
                </div>
                <div>
                  <label class="block text-xs text-slate-500 mb-1">Operasional (%)</label>
                  <input v-model="unitForm.operational_pct" type="number" step="0.1" min="0" max="100" class="w-full border border-slate-300 rounded-xl px-2 py-1.5 text-sm" />
                </div>
              </div>
            </div>

            <div v-if="editingUnit" class="flex items-center gap-2">
              <input v-model="unitForm.is_active" type="checkbox" id="unit_active" class="rounded text-emerald-600" />
              <label for="unit_active" class="text-xs font-medium text-slate-700">Unit Aktif</label>
            </div>

            <div class="flex gap-3 pt-2">
              <button type="button" @click="showUnitModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2 rounded-xl text-sm font-semibold">Batal</button>
              <button type="submit" :disabled="unitForm.processing" class="flex-1 bg-emerald-600 text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-emerald-700 disabled:opacity-60">
                Simpan
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Modal Add / Edit Poly Klinik -->
    <Teleport to="body">
      <div v-if="showPolyModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showPolyModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
          <h2 class="text-base font-bold text-slate-800 mb-1">{{ editingPoly ? 'Edit Poli Klinik' : 'Tambah Poli Klinik Baru' }}</h2>
          <p class="text-xs text-slate-400 mb-4">Unit Layanan: {{ selectedUnitForPoly?.name || 'Pilih Unit Induk' }}</p>

          <form @submit.prevent="submitPoly" class="space-y-4">
            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Unit Layanan Induk *</label>
              <select
                v-model="polyForm.service_unit_id"
                required
                class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 bg-slate-50"
              >
                <option v-for="u in serviceUnits" :key="u.id" :value="u.id">{{ u.name }}</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-medium text-slate-700 mb-1">Nama Poli Klinik *</label>
              <input v-model="polyForm.name" type="text" required placeholder="mis. Poli Fisioterapi, Poli Jantung..." class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500" />
            </div>

            <div v-if="editingPoly" class="flex items-center gap-2 pt-1">
              <input v-model="polyForm.is_active" type="checkbox" id="poly_active" class="rounded text-emerald-600" />
              <label for="poly_active" class="text-xs font-medium text-slate-700">Status Poli Aktif</label>
            </div>

            <div class="flex gap-3 pt-2">
              <button type="button" @click="showPolyModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2 rounded-xl text-sm font-semibold">Batal</button>
              <button type="submit" :disabled="polyForm.processing" class="flex-1 bg-emerald-600 text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-emerald-700 disabled:opacity-60">
                {{ editingPoly ? 'Perbarui Poli' : 'Simpan Poli Baru' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
