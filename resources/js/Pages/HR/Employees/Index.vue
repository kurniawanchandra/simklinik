<script setup>
import { ref, reactive } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, router } from '@inertiajs/vue3'
import { PlusIcon, PencilIcon, TrashIcon } from '@heroicons/vue/24/outline'

const props = defineProps({ employees: Object, filters: Object })

const showModal = ref(false)
const editingEmployee = ref(null)

const form = useForm({
  name: '', nik: '', phone: '', address: '', birth_date: '', gender: '',
  position: 'nurse', department: '', join_date: '', employment_type: 'permanent',
  basic_salary: '', position_allowance: '0',
  bank_name: '', bank_account_number: '', bank_account_name: '',
})

const positionLabel = {
  doctor: 'Dokter', nurse: 'Perawat', midwife: 'Bidan',
  pharmacist: 'Apoteker', admin: 'Administrasi', general: 'Umum'
}
const positionColor = {
  doctor: 'bg-blue-100 text-blue-700', nurse: 'bg-violet-100 text-violet-700',
  midwife: 'bg-pink-100 text-pink-700', pharmacist: 'bg-teal-100 text-teal-700',
  admin: 'bg-amber-100 text-amber-700', general: 'bg-slate-100 text-slate-600'
}

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0)
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID') : '-'
const filters = reactive({ ...props.filters })

const applyFilters = () => router.get('/hr/employees', filters, { preserveState: true })

const openCreate = () => {
  editingEmployee.value = null
  form.reset()
  showModal.value = true
}

const openEdit = (emp) => {
  editingEmployee.value = emp
  form.name = emp.name; form.nik = emp.nik; form.phone = emp.phone || ''
  form.position = emp.position; form.department = emp.department || ''
  form.join_date = emp.join_date; form.employment_type = emp.employment_type
  form.basic_salary = emp.basic_salary; form.position_allowance = emp.position_allowance
  form.bank_name = emp.bank_name || ''; form.bank_account_number = emp.bank_account_number || ''
  form.bank_account_name = emp.bank_account_name || ''
  showModal.value = true
}

const submitEmployee = () => {
  if (editingEmployee.value) {
    form.put(`/hr/employees/${editingEmployee.value.id}`, { onSuccess: () => { showModal.value = false; form.reset() } })
  } else {
    form.post('/hr/employees', { onSuccess: () => { showModal.value = false; form.reset() } })
  }
}

const deleteEmployee = (id, name) => {
  if (confirm(`Nonaktifkan karyawan ${name}?`)) {
    router.delete(`/hr/employees/${id}`, { preserveScroll: true })
  }
}
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Data Karyawan</h1>
    </template>

    <div class="space-y-5">
      <!-- Toolbar -->
      <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="flex flex-wrap gap-3 items-center">
          <input v-model="filters.search" @keyup.enter="applyFilters" type="text" placeholder="Cari nama/NIK..." class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-48 focus:ring-2 focus:ring-emerald-500" />
          <select v-model="filters.position" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Posisi</option>
            <option v-for="(label, val) in positionLabel" :key="val" :value="val">{{ label }}</option>
          </select>
          <button @click="applyFilters" class="bg-slate-700 text-white px-4 py-2 rounded-lg text-sm">Filter</button>
          <div class="ml-auto">
            <button @click="openCreate" class="bg-violet-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-2 hover:bg-violet-700">
              <PlusIcon class="w-4 h-4" /> Tambah Karyawan
            </button>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 border-b border-slate-200">
            <tr>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">No. Karyawan</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Nama</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Posisi</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Bergabung</th>
              <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Gaji Pokok</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Status</th>
              <th class="text-center px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="employees.data.length === 0">
              <td colspan="7" class="text-center py-12 text-slate-400">Belum ada data karyawan.</td>
            </tr>
            <tr v-for="emp in employees.data" :key="emp.id" class="hover:bg-slate-50">
              <td class="px-4 py-3"><span class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded">{{ emp.employee_number }}</span></td>
              <td class="px-4 py-3">
                <p class="font-medium text-slate-800">{{ emp.name }}</p>
                <p class="text-xs text-slate-400">{{ emp.nik }}</p>
              </td>
              <td class="px-4 py-3">
                <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', positionColor[emp.position]]">{{ positionLabel[emp.position] }}</span>
              </td>
              <td class="px-4 py-3 text-slate-600 text-xs">{{ formatDate(emp.join_date) }}</td>
              <td class="px-4 py-3 text-right font-medium text-slate-800">{{ formatCurrency(emp.basic_salary) }}</td>
              <td class="px-4 py-3">
                <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', emp.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700']">{{ emp.is_active ? 'Aktif' : 'Nonaktif' }}</span>
              </td>
              <td class="px-4 py-3 text-center">
                <div class="flex items-center justify-center gap-2">
                  <button @click="openEdit(emp)" class="text-blue-500 hover:text-blue-700 p-1 rounded hover:bg-blue-50"><PencilIcon class="w-4 h-4" /></button>
                  <button @click="deleteEmployee(emp.id, emp.name)" class="text-red-500 hover:text-red-700 p-1 rounded hover:bg-red-50"><TrashIcon class="w-4 h-4" /></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60" @click="showModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
          <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-800">{{ editingEmployee ? 'Edit Karyawan' : 'Tambah Karyawan Baru' }}</h2>
            <button @click="showModal = false" class="text-slate-400">&times;</button>
          </div>
          <form @submit.prevent="submitEmployee" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div class="col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                <input v-model="form.name" type="text" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
                <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</p>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">NIK *</label>
                <input v-model="form.nik" type="text" required maxlength="16" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
                <p v-if="form.errors.nik" class="text-red-500 text-xs mt-1">{{ form.errors.nik }}</p>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">No. Telepon</label>
                <input v-model="form.phone" type="tel" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Posisi *</label>
                <select v-model="form.position" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                  <option v-for="(label, val) in positionLabel" :key="val" :value="val">{{ label }}</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Departemen</label>
                <input v-model="form.department" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Bergabung *</label>
                <input v-model="form.join_date" type="date" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Status Kerja</label>
                <select v-model="form.employment_type" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                  <option value="permanent">Tetap</option>
                  <option value="contract">Kontrak</option>
                  <option value="freelance">Freelance</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Gaji Pokok (Rp) *</label>
                <input v-model="form.basic_salary" type="number" required min="0" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
                <p v-if="form.errors.basic_salary" class="text-red-500 text-xs mt-1">{{ form.errors.basic_salary }}</p>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tunjangan Jabatan (Rp)</label>
                <input v-model="form.position_allowance" type="number" min="0" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
              </div>
            </div>

            <div class="pt-2 border-t border-slate-100">
              <p class="text-xs font-semibold text-slate-500 mb-3">Informasi Bank (untuk transfer gaji)</p>
              <div class="grid grid-cols-3 gap-3">
                <div>
                  <label class="block text-xs font-medium text-slate-700 mb-1">Nama Bank</label>
                  <input v-model="form.bank_name" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="BRI, BCA, dll" />
                </div>
                <div>
                  <label class="block text-xs font-medium text-slate-700 mb-1">No. Rekening</label>
                  <input v-model="form.bank_account_number" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
                </div>
                <div>
                  <label class="block text-xs font-medium text-slate-700 mb-1">Atas Nama</label>
                  <input v-model="form.bank_account_name" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" />
                </div>
              </div>
            </div>

            <div class="flex gap-3 pt-2">
              <button type="button" @click="showModal = false" class="flex-1 border border-slate-300 text-slate-700 px-4 py-2.5 rounded-xl text-sm">Batal</button>
              <button type="submit" :disabled="form.processing" class="flex-1 bg-violet-600 text-white px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-violet-700 disabled:opacity-60">
                {{ form.processing ? 'Menyimpan...' : (editingEmployee ? 'Update Karyawan' : 'Simpan Karyawan') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>
