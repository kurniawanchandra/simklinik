<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ accounts: Array })

const typeConfig = {
  asset: { label: 'Aset', color: 'bg-blue-100 text-blue-700' },
  liability: { label: 'Kewajiban', color: 'bg-rose-100 text-rose-700' },
  equity: { label: 'Ekuitas', color: 'bg-emerald-100 text-emerald-700' },
  revenue: { label: 'Pendapatan', color: 'bg-teal-100 text-teal-700' },
  expense: { label: 'Biaya', color: 'bg-orange-100 text-orange-700' },
}

const groupedAccounts = props.accounts.reduce((acc, account) => {
  const type = account.type
  if (!acc[type]) acc[type] = []
  acc[type].push(account)
  return acc
}, {})
</script>

<template>
  <AppLayout>
    <template #header>
      <h1 class="text-lg font-semibold text-slate-800">Chart of Accounts (CoA)</h1>
    </template>

    <div class="space-y-4">
      <div class="bg-blue-50 border border-blue-200 rounded-xl p-3">
        <p class="text-xs text-blue-700">📊 Chart of Accounts ini adalah tulang punggung sistem akuntansi. Setiap transaksi yang di-post akan otomatis membuat jurnal berdasarkan akun di bawah ini.</p>
      </div>

      <div v-for="(accounts, type) in groupedAccounts" :key="type" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center gap-3">
          <span :class="['text-xs px-3 py-1 rounded-full font-semibold', typeConfig[type]?.color]">{{ typeConfig[type]?.label }}</span>
          <span class="text-xs text-slate-400">{{ accounts.length }} akun</span>
        </div>
        <table class="w-full text-sm">
          <thead class="bg-slate-50">
            <tr>
              <th class="text-left px-5 py-2 text-xs font-semibold text-slate-500">Kode</th>
              <th class="text-left px-5 py-2 text-xs font-semibold text-slate-500">Nama Akun</th>
              <th class="text-left px-5 py-2 text-xs font-semibold text-slate-500">Normal Balance</th>
              <th class="text-left px-5 py-2 text-xs font-semibold text-slate-500">Status</th>
              <th class="text-left px-5 py-2 text-xs font-semibold text-slate-500">Sub-Akun</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <template v-for="acc in accounts" :key="acc.id">
              <tr :class="['hover:bg-slate-50', !acc.parent_id ? 'font-semibold bg-slate-50/50' : '']">
                <td class="px-5 py-2.5">
                  <span class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded">{{ acc.code }}</span>
                </td>
                <td class="px-5 py-2.5">
                  <span :class="acc.parent_id ? 'pl-4 text-slate-600' : 'text-slate-800'">{{ acc.name }}</span>
                </td>
                <td class="px-5 py-2.5">
                  <span :class="['text-xs px-2 py-0.5 rounded', acc.normal_balance === 'debit' ? 'bg-blue-50 text-blue-600' : 'bg-rose-50 text-rose-600']">{{ acc.normal_balance }}</span>
                </td>
                <td class="px-5 py-2.5">
                  <span :class="['text-xs px-2 py-0.5 rounded', acc.is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400']">{{ acc.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </td>
                <td class="px-5 py-2.5">
                  <span v-if="acc.children?.length > 0" class="text-xs text-slate-400">{{ acc.children.length }} sub-akun</span>
                  <span v-else class="text-xs text-slate-300">—</span>
                </td>
              </tr>
              <!-- Children -->
              <tr v-for="child in acc.children" :key="child.id" class="hover:bg-slate-50 bg-white">
                <td class="px-5 py-2">
                  <span class="font-mono text-xs text-slate-400 pl-4">{{ child.code }}</span>
                </td>
                <td class="px-5 py-2 pl-10 text-slate-500 text-xs">↳ {{ child.name }}</td>
                <td class="px-5 py-2"><span :class="['text-xs px-2 py-0.5 rounded', child.normal_balance === 'debit' ? 'bg-blue-50 text-blue-600' : 'bg-rose-50 text-rose-600']">{{ child.normal_balance }}</span></td>
                <td class="px-5 py-2"><span :class="['text-xs', child.is_active ? 'text-emerald-600' : 'text-slate-400']">{{ child.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td></td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>
