<script setup>
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { 
  CheckCircleIcon, XCircleIcon, 
  MagnifyingGlassIcon, ShieldCheckIcon, ClockIcon, TrashIcon, UserGroupIcon
} from '@heroicons/vue/24/outline'

const props = defineProps({
  users: Array,
  filters: Object,
  pendingCount: Number,
  availableRoles: Array,
})

const search = ref(props.filters.search || '')
const currentStatus = ref(props.filters.status || 'all')

const applyFilter = (status = currentStatus.value) => {
  currentStatus.value = status
  router.get(
    '/users',
    { search: search.value, status: status },
    { preserveState: true, replace: true }
  )
}

const approveUser = (user) => {
  if (confirm(`Setujui akun ${user.name} (${user.email}) dengan peran ${user.role}?`)) {
    router.post(`/users/${user.id}/approve`, { role: user.role }, {
      preserveScroll: true,
    })
  }
}

const changeUserRole = (user, newRole) => {
  router.post(`/users/${user.id}/role`, { role: newRole }, {
    preserveScroll: true,
  })
}

const rejectUser = (user) => {
  if (confirm(`Nonaktifkan / Cabut izin akun ${user.name} (${user.email})?`)) {
    router.post(`/users/${user.id}/reject`, {}, {
      preserveScroll: true,
    })
  }
}

const deleteUser = (user) => {
  if (confirm(`Hapus permanen akun ${user.name} (${user.email})?`)) {
    router.delete(`/users/${user.id}`, {
      preserveScroll: true,
    })
  }
}
</script>

<template>
  <AppLayout>
    <Head title="Manajemen Pengguna & Hak Akses - SIMKLINIK" />

    <template #header>
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-800">Manajemen Pengguna & Persetujuan Akun</h1>
          <p class="text-xs text-slate-500 mt-0.5">Kelola akses akun, persetujuan pendaftaran, dan hak akses pengguna di SIMKLINIK.</p>
        </div>

        <div v-if="pendingCount > 0" class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-800 px-3 py-1.5 rounded-xl text-xs font-semibold animate-pulse">
          <ClockIcon class="w-4 h-4 text-amber-600" />
          <span>{{ pendingCount }} Akun Menunggu Persetujuan</span>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Filter & Search Bar -->
      <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Status Tabs -->
        <div class="flex items-center bg-slate-100 p-1 rounded-xl gap-1">
          <button
            @click="applyFilter('all')"
            :class="[
              'px-4 py-2 text-xs font-medium rounded-lg transition-all',
              currentStatus === 'all'
                ? 'bg-white text-slate-800 shadow-sm font-semibold'
                : 'text-slate-600 hover:text-slate-900'
            ]"
          >
            Semua Akun ({{ users.length }})
          </button>
          <button
            @click="applyFilter('pending')"
            :class="[
              'px-4 py-2 text-xs font-medium rounded-lg transition-all flex items-center gap-1.5',
              currentStatus === 'pending'
                ? 'bg-white text-amber-700 shadow-sm font-semibold'
                : 'text-slate-600 hover:text-slate-900'
            ]"
          >
            <span>Menunggu Persetujuan</span>
            <span v-if="pendingCount > 0" class="bg-amber-500 text-white text-[10px] px-1.5 py-0.5 rounded-full font-bold">
              {{ pendingCount }}
            </span>
          </button>
          <button
            @click="applyFilter('approved')"
            :class="[
              'px-4 py-2 text-xs font-medium rounded-lg transition-all',
              currentStatus === 'approved'
                ? 'bg-white text-emerald-700 shadow-sm font-semibold'
                : 'text-slate-600 hover:text-slate-900'
            ]"
          >
            Disetujui
          </button>
        </div>

        <!-- Search Input -->
        <div class="relative w-full md:w-72">
          <input
            v-model="search"
            @keyup.enter="applyFilter()"
            type="text"
            placeholder="Cari nama atau email..."
            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all"
          />
          <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
        </div>
      </div>

      <!-- User List Table -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                <th class="py-3.5 px-4">Pengguna</th>
                <th class="py-3.5 px-4">Email</th>
                <th class="py-3.5 px-4">Hak Akses / Peran</th>
                <th class="py-3.5 px-4">Status Persetujuan</th>
                <th class="py-3.5 px-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
              <tr v-if="users.length === 0">
                <td colspan="5" class="py-8 text-center text-slate-400">
                  Tidak ada data pengguna yang sesuai dengan filter.
                </td>
              </tr>
              <tr 
                v-for="user in users" 
                :key="user.id"
                :class="[
                  'hover:bg-slate-50/80 transition-colors',
                  !user.is_approved ? 'bg-amber-50/30' : ''
                ]"
              >
                <td class="py-3.5 px-4">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center font-bold text-slate-600 flex-shrink-0">
                      {{ user.name.charAt(0).toUpperCase() }}
                    </div>
                    <div>
                      <p class="font-semibold text-slate-800 flex items-center gap-1.5">
                        {{ user.name }}
                        <span v-if="user.email === 'admin@simklinik.com'" class="inline-flex items-center gap-1 bg-purple-100 text-purple-700 text-[10px] font-bold px-2 py-0.5 rounded-full">
                          <ShieldCheckIcon class="w-3 h-3" /> Utama
                        </span>
                      </p>
                      <p class="text-[11px] text-slate-400">ID: #{{ user.id }} • {{ user.created_at }}</p>
                    </div>
                  </div>
                </td>
                <td class="py-3.5 px-4 font-mono text-slate-600">
                  {{ user.email }}
                </td>
                <td class="py-3.5 px-4">
                  <template v-if="user.email === 'admin@simklinik.com'">
                    <span class="inline-flex items-center gap-1 bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold px-2.5 py-1 rounded-xl">
                      <UserGroupIcon class="w-3.5 h-3.5" /> Super Admin
                    </span>
                  </template>
                  <template v-else>
                    <select
                      v-model="user.role"
                      @change="changeUserRole(user, user.role)"
                      class="bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-xl px-2.5 py-1.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none transition-all"
                    >
                      <option v-for="r in availableRoles" :key="r.id" :value="r.id">
                        {{ r.name }}
                      </option>
                    </select>
                  </template>
                </td>
                <td class="py-3.5 px-4">
                  <span 
                    v-if="user.is_approved" 
                    class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 text-[11px] font-semibold px-2.5 py-1 rounded-full border border-emerald-200"
                  >
                    <CheckCircleIcon class="w-3.5 h-3.5 text-emerald-600" /> Disetujui
                  </span>
                  <span 
                    v-else 
                    class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 text-[11px] font-semibold px-2.5 py-1 rounded-full border border-amber-200"
                  >
                    <ClockIcon class="w-3.5 h-3.5 text-amber-600" /> Menunggu Persetujuan
                  </span>
                </td>
                <td class="py-3.5 px-4 text-right space-x-2">
                  <template v-if="user.email !== 'admin@simklinik.com'">
                    <button
                      v-if="!user.is_approved"
                      @click="approveUser(user)"
                      class="inline-flex items-center gap-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-sm transition-all"
                    >
                      <CheckCircleIcon class="w-3.5 h-3.5" /> Setujui Akun
                    </button>
                    <button
                      v-else
                      @click="rejectUser(user)"
                      class="inline-flex items-center gap-1 bg-slate-100 hover:bg-amber-100 text-slate-700 hover:text-amber-800 text-xs font-medium px-3 py-1.5 rounded-xl transition-all"
                    >
                      <XCircleIcon class="w-3.5 h-3.5 text-amber-600" /> Cabut Akses
                    </button>
                    <button
                      @click="deleteUser(user)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-slate-100 hover:bg-red-100 text-slate-400 hover:text-red-600 transition-colors"
                      title="Hapus Akun"
                    >
                      <TrashIcon class="w-4 h-4" />
                    </button>
                  </template>
                  <span v-else class="text-[11px] text-slate-400 italic">Protected</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
