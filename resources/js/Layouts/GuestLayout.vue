<script setup>
import { Link } from '@inertiajs/vue3'
</script>

<template>
  <div class="min-h-screen bg-slate-900 flex flex-col justify-center items-center p-4 relative overflow-hidden font-sans">
    <!-- Decorative background elements -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10 space-y-6">
      <!-- Clinic Logo & Brand Header -->
      <div class="text-center space-y-2">
        <Link href="/" class="inline-flex items-center gap-3 group">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 p-0.5 shadow-lg shadow-emerald-500/20 group-hover:scale-105 transition-transform duration-200">
            <div class="w-full h-full bg-slate-900 rounded-[14px] flex items-center justify-center">
              <svg class="w-7 h-7 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
              </svg>
            </div>
          </div>
          <div class="text-left">
            <h1 class="text-xl font-bold text-white tracking-tight">SIMKLINIK</h1>
            <p class="text-xs font-medium text-emerald-400 uppercase tracking-widest">Warno Husada</p>
          </div>
        </Link>
      </div>

      <!-- Main Card Container -->
      <div class="bg-slate-800/80 backdrop-blur-xl border border-slate-700/60 rounded-3xl p-8 shadow-2xl shadow-black/40">
        <slot />
      </div>

      <!-- Footer Note -->
      <p class="text-center text-xs text-slate-500">
        &copy; {{ new Date().getFullYear() }} SIMKLINIK WARNO HUSADA &mdash; Sistem Informasi Manajemen Klinik
      </p>
    </div>
  </div>
</template>
