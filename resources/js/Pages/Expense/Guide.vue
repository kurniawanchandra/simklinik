<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link } from '@inertiajs/vue3'
import { 
  BanknotesIcon, ArrowTrendingDownIcon, CheckCircleIcon,
  InformationCircleIcon, BookOpenIcon, ScaleIcon,
  AcademicCapIcon, CurrencyDollarIcon, PlusIcon,
  MagnifyingGlassIcon, ArrowPathIcon, ShieldCheckIcon,
  ReceiptPercentIcon, LightBulbIcon, DocumentCheckIcon
} from '@heroicons/vue/24/outline'
import { formatCurrency } from '@/Utils/formatters'

const props = defineProps({
  accounts: Array,
  summary: Object,
})

const activeTab = ref('categories')
const searchQuery = ref('')

const categoryList = [
  {
    key: 'medicine',
    title: 'Obat-obatan & Farmasi',
    icon: '💊',
    color: 'border-blue-500 bg-blue-50 text-blue-900',
    headerBg: 'bg-blue-600 text-white',
    badge: 'Direct Cost (HPP Medis)',
    description: 'Seluruh biaya pembelian obat-obatan dari Distributor / PBF (Pedagang Besar Farmasi) untuk stok Apotek Klinik.',
    examples: ['Paracetamol, Amoxicillin, Ibuprofen', 'Injeksi, Infus, Salep, Vitamin', 'Vaksinasi & Sirup Obat Anak'],
    journalCode: '5-1001 (Biaya Pembelian Obat)',
    impact: 'Mempengaruhi HPP Medis pada Laporan Laba Rugi dan Saldo Persediaan Obat di Neraca.'
  },
  {
    key: 'bmhp',
    title: 'Bahan Medis Habis Pakai (BMHP)',
    icon: '💉',
    color: 'border-teal-500 bg-teal-50 text-teal-900',
    headerBg: 'bg-teal-600 text-white',
    badge: 'Direct Cost (Variabel)',
    description: 'Biaya perlengkapan medis sekali pakai yang digunakan langsung saat tindakan medis/keperawatan pasien.',
    examples: ['Spuit/Suntikan, Kasa Steril, Perban', 'Alkohol 70%, Betadine, Handscoon/Sarung Tangan', 'Kateter, Infuset, Jarum Bekam/Jahit'],
    journalCode: '5-1002 (Biaya BMHP)',
    impact: 'Langsung menambah biaya operasional pelayanan dan sebanding dengan jumlah kunjungan pasien.'
  },
  {
    key: 'operational',
    title: 'Biaya Operasional Rutin',
    icon: '⚡',
    color: 'border-amber-500 bg-amber-50 text-amber-900',
    headerBg: 'bg-amber-600 text-white',
    badge: 'Fixed / Semi-Variable Cost',
    description: 'Pengeluaran rutin bulanan untuk mendukung keberlangsungan operasional fisik dan adm gedung klinik.',
    examples: ['Tagihan Listrik PLN & Air PDAM', 'Internet Bandwidth & Telepon Klinik', 'Kebersihan, Alat Tulis Kantor (ATK), Cetak Form Medis'],
    journalCode: '5-2001 s.d 5-2005 (Biaya Operasional)',
    impact: 'Biaya tetap rutin yang wajib dikendalikan agar rasio biaya operasional terhadap pendapatan tetap sehat.'
  },
  {
    key: 'maintenance',
    title: 'Pemeliharaan & Maintenance',
    icon: '🛠️',
    color: 'border-indigo-500 bg-indigo-50 text-indigo-900',
    headerBg: 'bg-indigo-600 text-white',
    badge: 'Semi-Variable Cost',
    description: 'Biaya perawatan berkala, kalibrasi alat kesehatan, serta perbaikan sarana prasarana fisik klinik.',
    examples: ['Kalibrasi Tensimeter & Autoclave', 'Service AC & Genset Klinik', 'Perbaikan Bed Pasien & Ruang Tunggu'],
    journalCode: '5-2002 (Biaya Pemeliharaan & Maintenance)',
    impact: 'Menjaga kelayakan izin operasional medis dan mencegah kerusakan berbiaya tinggi di kemudian hari.'
  },
  {
    key: 'salary',
    title: 'Gaji, Tunjangan & Jasa Medis',
    icon: '👨‍⚕️',
    color: 'border-purple-500 bg-purple-50 text-purple-900',
    headerBg: 'bg-purple-600 text-white',
    badge: 'Fixed & Variable (SDM)',
    description: 'Kewajiban pengeluaran untuk imbalan kerja dokter, perawat, bidan, staf apotek, dan manajemen.',
    examples: ['Gaji Pokok & Tunjangan Jabatan Karyawan', 'Jasa Medis Dokter Per Pasien / Per Shift', 'Iuran BPJS Kesehatan & Ketenagakerjaan Employer'],
    journalCode: '5-3001 s.d 5-3003 (Biaya SDM & Jasa Medis)',
    impact: 'Merupakan komponen biaya terbesar di klinik yang menentukan kualitas pelayanan pasien.'
  },
  {
    key: 'other',
    title: 'Biaya Lain-lain & Administrasi',
    icon: '📦',
    color: 'border-rose-500 bg-rose-50 text-rose-900',
    headerBg: 'bg-rose-600 text-white',
    badge: 'Miscellaneous Cost',
    description: 'Pengeluaran non-operasional langsung, biaya tak terduga, administrasi bank, atau penyusutan alkes.',
    examples: ['Biaya Transfer Bank & Administrasi', 'Penyusutan Peralatan Medis & Inventaris', 'Biaya Perizinan SIP/SLO & Retribusi Sampah Medis'],
    journalCode: '5-4001, 5-9001 (Biaya Lain-lain & Penyusutan)',
    impact: 'Dicatat secara teratur untuk memastikan kepatuhan pajak dan depresiasi aset tepat nilai.'
  }
]

const filteredAccounts = computed(() => {
  if (!searchQuery.value) return props.accounts || []
  const q = searchQuery.value.toLowerCase()
  return (props.accounts || []).filter(a => 
    a.code.toLowerCase().includes(q) || 
    a.name.toLowerCase().includes(q)
  )
})

const getCategoryTotal = (catKey) => {
  const item = (props.summary?.category_totals || []).find(c => c.expense_category === catKey)
  return item ? item.total : 0
}
</script>

<template>
  <AppLayout>
    <template #header>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
            <BookOpenIcon class="w-6 h-6 text-emerald-600" />
            Penjelasan & Panduan Biaya Klinik
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">Struktur penggolongan biaya, sistem kas kecil, alur otorisasi, dan integrasi jurnal akuntansi SimKlinik</p>
        </div>
        <div class="flex items-center gap-2">
          <Link href="/expense" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3.5 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
            <PlusIcon class="w-4 h-4" /> Catat Pengeluaran
          </Link>
          <Link href="/petty-cash" class="bg-slate-800 hover:bg-slate-900 text-white px-3.5 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
            <BanknotesIcon class="w-4 h-4" /> Kas Kecil
          </Link>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Top Summary Widgets -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Bulan Ini -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">Pengeluaran Posted (Bulan Ini)</p>
            <p class="text-lg font-bold text-slate-900 mt-1">{{ formatCurrency(summary?.total_this_month || 0) }}</p>
            <p class="text-[11px] text-emerald-600 mt-0.5 font-medium">{{ summary?.count_this_month || 0 }} transaksi berhasil di-post</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
            <ArrowTrendingDownIcon class="w-6 h-6" />
          </div>
        </div>

        <!-- Kas Kecil Terbayar -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">Kas Kecil Dicairkan (Bulan Ini)</p>
            <p class="text-lg font-bold text-slate-900 mt-1">{{ formatCurrency(summary?.petty_cash_disbursed_this_month || 0) }}</p>
            <p class="text-[11px] text-amber-600 mt-0.5 font-medium">{{ summary?.petty_cash_pending || 0 }} pengajuan pending approval</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
            <BanknotesIcon class="w-6 h-6" />
          </div>
        </div>

        <!-- Akun COA Biaya -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">Total Akun Biaya (COA)</p>
            <p class="text-lg font-bold text-slate-900 mt-1">{{ accounts?.length || 0 }} Akun</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Terdaftar di kelompok 5-0000</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
            <ScaleIcon class="w-6 h-6" />
          </div>
        </div>

        <!-- Kepatuhan Jurnal -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">Integrasi Akuntansi</p>
            <p class="text-sm font-bold text-emerald-600 mt-1 flex items-center gap-1">
              <CheckCircleIcon class="w-4 h-4" /> Real-time Auto Journal
            </p>
            <p class="text-[11px] text-slate-500 mt-0.5">Otomatis sync ke PHU & Laba Rugi</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
            <DocumentCheckIcon class="w-6 h-6" />
          </div>
        </div>
      </div>

      <!-- Main Navigation Tabs -->
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 bg-slate-50/70 px-4 flex gap-2 overflow-x-auto">
          <button 
            @click="activeTab = 'categories'"
            :class="['py-3 px-4 text-xs font-bold border-b-2 transition flex items-center gap-2 whitespace-nowrap', activeTab === 'categories' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-slate-600 hover:text-slate-900']"
          >
            <ReceiptPercentIcon class="w-4 h-4" /> 1. Kategori & Jenis Biaya
          </button>
          <button 
            @click="activeTab = 'workflow'"
            :class="['py-3 px-4 text-xs font-bold border-b-2 transition flex items-center gap-2 whitespace-nowrap', activeTab === 'workflow' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-slate-600 hover:text-slate-900']"
          >
            <ShieldCheckIcon class="w-4 h-4" /> 2. Alur Pengeluaran & Kas Kecil
          </button>
          <button 
            @click="activeTab = 'coa'"
            :class="['py-3 px-4 text-xs font-bold border-b-2 transition flex items-center gap-2 whitespace-nowrap', activeTab === 'coa' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-slate-600 hover:text-slate-900']"
          >
            <ScaleIcon class="w-4 h-4" /> 3. Pemetaan Akun Jurnal (COA)
          </button>
          <button 
            @click="activeTab = 'cost_control'"
            :class="['py-3 px-4 text-xs font-bold border-b-2 transition flex items-center gap-2 whitespace-nowrap', activeTab === 'cost_control' ? 'border-emerald-600 text-emerald-700 bg-white' : 'border-transparent text-slate-600 hover:text-slate-900']"
          >
            <LightBulbIcon class="w-4 h-4" /> 4. Panduan Efisiensi & Kontrol
          </button>
        </div>

        <div class="p-6">
          <!-- TAB 1: KATEGORI & JENIS BIAYA -->
          <div v-if="activeTab === 'categories'" class="space-y-6">
            <div class="bg-gradient-to-r from-slate-900 to-emerald-950 rounded-xl p-5 text-white shadow-inner flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
              <div>
                <span class="text-[10px] font-bold uppercase tracking-widest text-emerald-400 bg-emerald-900/60 px-2.5 py-0.5 rounded-full border border-emerald-700/50">Struktur Pengeluaran Klinik</span>
                <h3 class="text-base font-bold mt-1 text-white">Klasifikasi Biaya Operasional Klinik Warno Husada</h3>
                <p class="text-xs text-slate-300 mt-1 max-w-2xl">
                  Pengeluaran klinik dikelompokkan ke dalam 6 kategori utama untuk mempermudah analisis Harga Pokok Penjualan (HPP) medis, rasio efisiensi operasional, serta pembuatan Laporan Laba Rugi.
                </p>
              </div>
              <div class="bg-white/10 backdrop-blur border border-white/20 p-3 rounded-lg text-xs text-emerald-200 min-w-[200px]">
                <p class="font-bold text-white mb-1">💡 Pengelompokan Utama:</p>
                <p>• <strong>Direct Cost:</strong> Obat & BMHP</p>
                <p>• <strong>Indirect/Fixed:</strong> Operasional & SDM</p>
              </div>
            </div>

            <!-- Categories Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
              <div v-for="cat in categoryList" :key="cat.key" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                  <!-- Card Header -->
                  <div :class="['px-4 py-3 flex items-center justify-between', cat.headerBg]">
                    <div class="flex items-center gap-2">
                      <span class="text-xl">{{ cat.icon }}</span>
                      <h4 class="font-bold text-sm leading-tight">{{ cat.title }}</h4>
                    </div>
                    <span class="text-[10px] font-semibold bg-white/20 px-2 py-0.5 rounded-full backdrop-blur">{{ cat.badge }}</span>
                  </div>

                  <!-- Content -->
                  <div class="p-4 space-y-3">
                    <p class="text-xs text-slate-600 leading-relaxed">{{ cat.description }}</p>
                    
                    <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100 space-y-1">
                      <p class="text-[11px] font-bold text-slate-700">Contoh Item Transaksi:</p>
                      <ul class="text-[11px] text-slate-600 list-disc list-inside space-y-0.5">
                        <li v-for="(ex, i) in cat.examples" :key="i">{{ ex }}</li>
                      </ul>
                    </div>

                    <div class="text-[11px] space-y-1 pt-1">
                      <p class="text-slate-500">Akun Jurnal Utama:</p>
                      <p class="font-mono font-semibold text-slate-800 bg-slate-100 px-2 py-1 rounded text-[10px] border border-slate-200 inline-block">
                        {{ cat.journalCode }}
                      </p>
                    </div>
                  </div>
                </div>

                <!-- Footer Summary info -->
                <div class="bg-slate-50 px-4 py-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
                  <span class="text-slate-500 font-medium">Bulan Ini:</span>
                  <span class="font-bold text-slate-800">{{ formatCurrency(getCategoryTotal(cat.key)) }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 2: ALUR PENGELUARAN & KAS KECIL -->
          <div v-if="activeTab === 'workflow'" class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
              <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <ShieldCheckIcon class="w-5 h-5 text-emerald-600" />
                Standar Operasional Prosedur (SOP) Pengeluaran Biaya
              </h3>
              <p class="text-xs text-slate-600 leading-relaxed">
                Setiap pengeluaran dana di Klinik Warno Husada harus dicatat dengan melampirkan bukti transaksi (kwitansi, nota, atau invoice supplier) serta mendapatkan persetujuan sesuai kewenangan.
              </p>

              <!-- Workflow Steps Visual -->
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <!-- Step 1 -->
                <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/60 relative">
                  <div class="w-7 h-7 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center mb-3">1</div>
                  <h4 class="font-bold text-sm text-slate-800">Pencatatan Transaksi (Draft)</h4>
                  <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Staf / Kasir memasukkan detail transaksi pengeluaran (Tanggal, Kategori, Nominal, Vendor, No. Kwitansi) dan memilih Akun COA terkait. Status awal adalah <strong>Draft</strong>.
                  </p>
                </div>

                <!-- Step 2 -->
                <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/60 relative">
                  <div class="w-7 h-7 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center mb-3">2</div>
                  <h4 class="font-bold text-sm text-slate-800">Verifikasi Bukti Kwitansi</h4>
                  <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Pemeriksaan keabsahan stempel vendor/supplier, kebenaran jumlah nominal, serta kelengkapan pertanggungjawaban fisik oleh bagian Keuangan/Bendahara.
                  </p>
                </div>

                <!-- Step 3 -->
                <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/60 relative">
                  <div class="w-7 h-7 rounded-full bg-purple-600 text-white font-bold text-xs flex items-center justify-center mb-3">3</div>
                  <h4 class="font-bold text-sm text-slate-800">Posting Jurnal Otomatis</h4>
                  <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Setelah tombol <strong>Post</strong> diklik, sistem secara otomatis menjurnal transaksi (Debit: Akun Biaya, Kredit: Kas/Bank/Kas Kecil) dan memperbarui Laporan Laba Rugi.
                  </p>
                </div>
              </div>
            </div>

            <!-- Petty Cash System Guide -->
            <div class="bg-amber-50/60 border border-amber-200 rounded-xl p-5 space-y-4">
              <div class="flex items-center gap-2">
                <BanknotesIcon class="w-6 h-6 text-amber-700" />
                <div>
                  <h3 class="text-sm font-bold text-amber-900">Sistem Kas Kecil (Petty Cash Rules)</h3>
                  <p class="text-xs text-amber-700">Mekanisme pengajuan dan pencairan dana kebutuhan mendesak skala kecil</p>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-700">
                <div class="bg-white p-4 rounded-xl border border-amber-200/80 space-y-2">
                  <h4 class="font-bold text-slate-800 flex items-center gap-1.5">
                    <CheckCircleIcon class="w-4 h-4 text-emerald-600" /> Ketentuan Nominal & Batas Kas Kecil
                  </h4>
                  <ul class="list-disc list-inside text-slate-600 space-y-1 text-[11px]">
                    <li>Minimal pengajuan: <strong>Rp 1.000</strong></li>
                    <li>Maksimal pengajuan per klaim: <strong>Rp 10.000.000</strong></li>
                    <li>Penggunaan kas kecil khusus untuk biaya mendesak, pembelian BMHP mendadak, atau operasional harian kasir.</li>
                  </ul>
                </div>

                <div class="bg-white p-4 rounded-xl border border-amber-200/80 space-y-2">
                  <h4 class="font-bold text-slate-800 flex items-center gap-1.5">
                    <ShieldCheckIcon class="w-4 h-4 text-blue-600" /> Tahapan Persetujuan Kas Kecil
                  </h4>
                  <ol class="list-decimal list-inside text-slate-600 space-y-1 text-[11px]">
                    <li><strong>Submit Request:</strong> Karyawan mengajukan permohonan via menu Kas Kecil.</li>
                    <li><strong>Approve / Reject:</strong> Manager / Bendahara menyetujui pengajuan.</li>
                    <li><strong>Disburse:</strong> Kasir mencairkan dana. Sistem otomatis menerbitkan Jurnal Kas Kecil.</li>
                  </ol>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 3: PEMETAAN AKUN JURNAL (COA) -->
          <div v-if="activeTab === 'coa'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
              <div>
                <h3 class="text-sm font-bold text-slate-800">Daftar Akun Biaya (Chart of Accounts)</h3>
                <p class="text-xs text-slate-500">Seluruh kode akun kelompok 5 (Biaya/Beban) yang terintegrasi dalam sistem akuntansi Klinik</p>
              </div>
              <div class="relative w-64">
                <input 
                  v-model="searchQuery" 
                  type="text" 
                  placeholder="Cari kode atau nama akun..." 
                  class="w-full pl-9 pr-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500"
                />
                <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-2" />
              </div>
            </div>

            <!-- Table of COA -->
            <div class="border border-slate-200 rounded-xl overflow-hidden shadow-sm">
              <table class="w-full text-xs">
                <thead class="bg-slate-800 text-white font-semibold uppercase text-[10px]">
                  <tr>
                    <th class="px-4 py-3 text-left w-24">Kode Akun</th>
                    <th class="px-4 py-3 text-left">Nama Akun Biaya</th>
                    <th class="px-4 py-3 text-center w-28">Normal Balance</th>
                    <th class="px-4 py-3 text-center w-24">Status</th>
                    <th class="px-4 py-3 text-left">Fungsi / Penggunaan Transaksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                  <tr v-for="acc in filteredAccounts" :key="acc.id" class="hover:bg-slate-50">
                    <td class="px-4 py-2.5 font-mono font-bold text-slate-700">{{ acc.code }}</td>
                    <td class="px-4 py-2.5 font-medium text-slate-800">{{ acc.name }}</td>
                    <td class="px-4 py-2.5 text-center uppercase font-mono text-[10px]">
                      <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded font-bold border border-blue-200">
                        {{ acc.normal_balance }}
                      </span>
                    </td>
                    <td class="px-4 py-2.5 text-center">
                      <span :class="['px-2 py-0.5 rounded text-[10px] font-semibold', acc.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500']">
                        {{ acc.is_active ? 'Aktif' : 'Non-Aktif' }}
                      </span>
                    </td>
                    <td class="px-4 py-2.5 text-slate-600 text-[11px]">
                      <span v-if="acc.code.startsWith('5-1')">Pengeluaran langsung medis (HPP Pembelian Obat / BMHP / Jasa Medis)</span>
                      <span v-else-if="acc.code.startsWith('5-2')">Operasional fisik klinik (Listrik, Pemeliharaan, ATK, Kebersihan)</span>
                      <span v-else-if="acc.code.startsWith('5-3')">Imbalan kerja SDM (Gaji Karyawan, BPJS Employer)</span>
                      <span v-else-if="acc.code.startsWith('5-4')">Biaya Non-Kas (Penyusutan Peralatan Medis / Inventaris)</span>
                      <span v-else>Biaya pendukung dan administrasi umum</span>
                    </td>
                  </tr>
                  <tr v-if="filteredAccounts.length === 0">
                    <td colspan="5" class="px-4 py-6 text-center text-slate-400">Tidak ada akun biaya yang cocok dengan kata kunci pencarian.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB 4: PANDUAN EFISIENSI & KONTROL BIAYA -->
          <div v-if="activeTab === 'cost_control'" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
              <!-- Strategy Card 1 -->
              <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-3 shadow-sm">
                <div class="flex items-center gap-2">
                  <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <LightBulbIcon class="w-5 h-5" />
                  </div>
                  <h4 class="font-bold text-sm text-slate-800">1. Pengendalian Biaya BMHP & Stok Obat</h4>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                  BMHP dan Obat merupakan komponen pengeluaran terbesar di klinik. Terapkan prinsip berikut untuk meminimalkan *waste* (pemborosan) dan kebocoran stok:
                </p>
                <ul class="list-disc list-inside text-xs text-slate-600 space-y-1 bg-slate-50 p-3 rounded-lg border border-slate-100">
                  <li>Terapkan metode <strong>FIFO (First In First Out)</strong> & FEFO (First Expired First Out) pada stok farmasi.</li>
                  <li>Lakukan rekonsiliasi pemakaian BMHP secara berkala berdasarkan rekam medis pelayanan pasien.</li>
                  <li>Manfaatkan pembelian dalam jumlah grosir ke PBF resmi untuk mendapatkan potongan harga (diskon vendor).</li>
                </ul>
              </div>

              <!-- Strategy Card 2 -->
              <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-3 shadow-sm">
                <div class="flex items-center gap-2">
                  <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                    <AcademicCapIcon class="w-5 h-5" />
                  </div>
                  <h4 class="font-bold text-sm text-slate-800">2. Rasio Ideal Biaya Operasional vs Pendapatan</h4>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                  Evaluasi rasio pengeluaran klinik secara rutin melalui laporan Laba/Rugi bulanan:
                </p>
                <div class="space-y-2 text-xs text-slate-700 bg-slate-50 p-3 rounded-lg border border-slate-100">
                  <div class="flex justify-between items-center">
                    <span>Target HPP Medis (Obat + BMHP):</span>
                    <span class="font-bold text-blue-700">Max 40% dari Pendapatan</span>
                  </div>
                  <div class="flex justify-between items-center">
                    <span>Target Biaya SDM (Gaji + Jasa Medis):</span>
                    <span class="font-bold text-purple-700">Max 35% dari Pendapatan</span>
                  </div>
                  <div class="flex justify-between items-center">
                    <span>Target Operasional & Maintenance:</span>
                    <span class="font-bold text-amber-700">Max 15% dari Pendapatan</span>
                  </div>
                </div>
              </div>

              <!-- Strategy Card 3 -->
              <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-3 shadow-sm md:col-span-2">
                <div class="flex items-center gap-2">
                  <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center">
                    <DocumentCheckIcon class="w-5 h-5" />
                  </div>
                  <h4 class="font-bold text-sm text-slate-800">3. Audit Transparansi & Akuntabilitas Kas Kecil</h4>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                  Setiap transaksi kas kecil wajib menyertakan foto/scan kwitansi fisik. Bendahara/Kasir melakukan opname saldo kas kecil secara mingguan (*petty cash count*) untuk memastikan saldo fisik sesuai dengan saldo pencatatan di SimKlinik.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
