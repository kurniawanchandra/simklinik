<script setup>
import { ref, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { 
  HomeIcon, BanknotesIcon, ArrowTrendingDownIcon, UserGroupIcon,
  CalculatorIcon, DocumentTextIcon, Bars3Icon, XMarkIcon,
  ChevronDownIcon, BellIcon, ArrowRightOnRectangleIcon,
  ChartBarIcon, DocumentChartBarIcon, BuildingOfficeIcon
} from '@heroicons/vue/24/outline'

const page = usePage()
const user = computed(() => page.props.auth.user)
const sidebarOpen = ref(false)
const expandedMenus = ref({
  master: true,
  revenue: true,
  expense: true,
  hr: true,
  accounting: true,
  reports: true,
})

const navigation = [
  { name: 'Dashboard', href: '/dashboard', icon: HomeIcon },
  {
    name: 'Master Data',
    icon: BuildingOfficeIcon,
    key: 'master',
    children: [
      { name: 'Unit & Poli Layanan', href: '/master/service-units' },
      { name: 'Persetujuan & User', href: '/users' },
    ]
  },
  {
    name: 'Pendapatan',
    icon: BanknotesIcon,
    key: 'revenue',
    children: [
      { name: 'Daftar Pendapatan', href: '/revenue' },
    ]
  },
  {
    name: 'Pengeluaran',
    icon: ArrowTrendingDownIcon,
    key: 'expense',
    children: [
      { name: 'Daftar Pengeluaran', href: '/expense' },
      { name: 'Kas Kecil', href: '/petty-cash' },
      { name: 'Detail Jurnal Biaya', href: '/accounting/reports/expense-detail' },
      { name: 'Penjelasan & Panduan Biaya', href: '/expense/guide' },
    ]
  },
  {
    name: 'HR & Payroll',
    icon: UserGroupIcon,
    key: 'hr',
    children: [
      { name: 'Data Karyawan', href: '/hr/employees' },
      { name: 'Penggajian', href: '/payroll' },
    ]
  },
  {
    name: 'Akuntansi',
    icon: CalculatorIcon,
    key: 'accounting',
    children: [
      { name: 'Chart of Accounts', href: '/accounting/coa' },
      { name: 'Buku Jurnal', href: '/accounting/journals' },
    ]
  },
  {
    name: 'Laporan',
    icon: DocumentChartBarIcon,
    key: 'reports',
    children: [
      { name: 'Grafik Unit & Poli Layanan', href: '/accounting/reports/unit-poly-analytics' },
      { name: 'Detail Jurnal Biaya', href: '/accounting/reports/expense-detail' },
      { name: 'Hasil Usaha (PHU)', href: '/accounting/reports/phu' },
      { name: 'Neraca', href: '/accounting/reports/balance-sheet' },
      { name: 'Laba Rugi', href: '/accounting/reports/profit-loss' },
      { name: 'Trial Balance', href: '/accounting/reports/trial-balance' },
    ]
  },
]

const toggleMenu = (key) => {
  expandedMenus.value[key] = !expandedMenus.value[key]
}

const isActive = (href) => {
  return window.location.pathname.startsWith(href) && href !== '/dashboard'
    ? true
    : window.location.pathname === href
}

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)
</script>

<template>
  <div class="min-h-screen bg-slate-50 font-sans">
    <!-- Mobile sidebar overlay -->
    <div v-if="sidebarOpen" class="fixed inset-0 z-40 lg:hidden" @click="sidebarOpen = false">
      <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    </div>

    <!-- Sidebar -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 flex flex-col transform transition-transform duration-300 ease-in-out lg:translate-x-0',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full'
      ]"
    >
      <!-- Logo -->
      <div class="flex items-center h-16 px-5 border-b border-slate-700">
        <div class="flex items-center space-x-3">
          <div class="w-9 h-9 bg-emerald-500 rounded-xl flex items-center justify-center">
            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd" />
            </svg>
          </div>
          <div>
            <p class="text-white font-bold text-sm leading-none">Warno Husada</p>
            <p class="text-slate-400 text-xs mt-0.5">SimKlinik v1.0</p>
          </div>
        </div>
        <button class="ml-auto lg:hidden text-slate-400" @click="sidebarOpen = false">
          <XMarkIcon class="w-5 h-5" />
        </button>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 px-3 py-4 overflow-y-auto custom-scrollbar">
        <div class="space-y-1">
          <template v-for="item in navigation" :key="item.name">
            <!-- Single item -->
            <Link
              v-if="!item.children"
              :href="item.href"
              :class="[
                'flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all duration-150 group',
                isActive(item.href)
                  ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-900/50'
                  : 'text-slate-300 hover:bg-slate-700 hover:text-white'
              ]"
            >
              <component :is="item.icon" class="w-5 h-5 mr-3 flex-shrink-0" />
              {{ item.name }}
            </Link>

            <!-- Expandable group -->
            <div v-else>
              <button
                @click="toggleMenu(item.key)"
                class="w-full flex items-center px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-700 hover:text-white transition-all duration-150"
              >
                <component :is="item.icon" class="w-5 h-5 mr-3 flex-shrink-0" />
                <span class="flex-1 text-left">{{ item.name }}</span>
                <ChevronDownIcon
                  :class="['w-4 h-4 transition-transform duration-200', expandedMenus[item.key] ? 'rotate-180' : '']"
                />
              </button>
              <div v-show="expandedMenus[item.key]" class="mt-1 ml-4 space-y-1 border-l border-slate-700 pl-3">
                <Link
                  v-for="child in item.children"
                  :key="child.href"
                  :href="child.href"
                  :class="[
                    'block px-3 py-2 rounded-md text-sm transition-all duration-150',
                    isActive(child.href)
                      ? 'bg-emerald-600/20 text-emerald-400 font-medium'
                      : 'text-slate-400 hover:text-white hover:bg-slate-700'
                  ]"
                >
                  {{ child.name }}
                </Link>
              </div>
            </div>
          </template>
        </div>
      </nav>

      <!-- User section -->
      <div class="border-t border-slate-700 p-3">
        <div class="flex items-center space-x-3 px-2 py-2">
          <div class="w-8 h-8 bg-emerald-600 rounded-full flex items-center justify-center flex-shrink-0">
            <span class="text-white text-xs font-bold">{{ user?.name?.charAt(0).toUpperCase() }}</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-white text-sm font-medium truncate">{{ user?.name }}</p>
            <p class="text-slate-400 text-xs truncate">{{ user?.email }}</p>
          </div>
          <Link href="/logout" method="post" as="button" class="text-slate-400 hover:text-red-400 transition-colors">
            <ArrowRightOnRectangleIcon class="w-5 h-5" />
          </Link>
        </div>
      </div>
    </aside>

    <!-- Main content -->
    <div class="lg:pl-64 flex flex-col min-h-screen">
      <!-- Top bar -->
      <header class="sticky top-0 z-30 bg-white/80 backdrop-blur-md border-b border-slate-200">
        <div class="flex items-center h-16 px-4 sm:px-6">
          <button class="lg:hidden text-slate-500 mr-3" @click="sidebarOpen = true">
            <Bars3Icon class="w-6 h-6" />
          </button>
          <div class="flex-1">
            <slot name="header">
              <h1 class="text-lg font-semibold text-slate-800">Dashboard</h1>
            </slot>
          </div>
          <div class="flex items-center space-x-3">
            <span class="text-xs text-slate-500 hidden sm:block">{{ new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
          </div>
        </div>
      </header>

      <!-- Flash messages -->
      <div class="px-4 sm:px-6 pt-4">
        <div v-if="$page.props.flash?.success" class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm mb-2">
          <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
          {{ $page.props.flash.success }}
        </div>
        <div v-if="$page.props.flash?.error" class="flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm mb-2">
          <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
          {{ $page.props.flash.error }}
        </div>
      </div>

      <!-- Page content -->
      <main class="flex-1 px-4 sm:px-6 py-4">
        <slot />
      </main>

      <footer class="px-6 py-3 text-center text-xs text-slate-400 border-t border-slate-200">
        SimKlinik &copy; {{ new Date().getFullYear() }} — Klinik Pratama Rawat Inap Warno Husada
      </footer>
    </div>
  </div>
</template>
