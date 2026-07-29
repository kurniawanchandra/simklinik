<script setup>
import Checkbox from '@/Components/Checkbox.vue'
import GuestLayout from '@/Layouts/GuestLayout.vue'
import InputError from '@/Components/InputError.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

defineProps({
  canResetPassword: { type: Boolean },
  status: { type: String },
})

const form = useForm({
  email: 'admin@simklinik.com',
  password: 'password',
  remember: false,
})

const submit = () => {
  form.post(route('login'), {
    onFinish: () => form.reset('password'),
  })
}

const fillDemo = (email, password = 'password') => {
  form.email = email
  form.password = password
}
</script>

<template>
  <GuestLayout>
    <Head title="Masuk Sistem - SIMKLINIK" />

    <div class="space-y-6">
      <div class="space-y-1">
        <h2 class="text-xl font-bold text-white">Selamat Datang Kembali</h2>
        <p class="text-xs text-slate-400">Masukkan kredensial Anda untuk mengakses sistem manajemen klinik.</p>
      </div>

      <div v-if="status" class="p-3 bg-emerald-500/10 border border-emerald-500/30 rounded-xl text-xs font-medium text-emerald-400">
        {{ status }}
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label for="email" class="block text-xs font-medium text-slate-300 mb-1">Alamat Email *</label>
          <input
            id="email"
            type="email"
            v-model="form.email"
            required
            autofocus
            autocomplete="username"
            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
            placeholder="nama@simklinik.com"
          />
          <InputError class="mt-1" :message="form.errors.email" />
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label for="password" class="block text-xs font-medium text-slate-300">Kata Sandi *</label>
            <Link
              v-if="canResetPassword"
              :href="route('password.request')"
              class="text-xs text-emerald-400 hover:text-emerald-300 hover:underline"
            >
              Lupa kata sandi?
            </Link>
          </div>
          <input
            id="password"
            type="password"
            v-model="form.password"
            required
            autocomplete="current-password"
            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
            placeholder="••••••••"
          />
          <InputError class="mt-1" :message="form.errors.password" />
        </div>

        <div class="flex items-center justify-between pt-1">
          <label class="flex items-center cursor-pointer">
            <Checkbox name="remember" v-model:checked="form.remember" class="rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500" />
            <span class="ms-2 text-xs text-slate-400">Ingat Saya di Perangkat Ini</span>
          </label>
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="w-full bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-semibold py-3 px-4 rounded-xl shadow-lg shadow-emerald-600/20 hover:shadow-emerald-500/30 transition-all duration-200 text-sm disabled:opacity-50"
        >
          {{ form.processing ? 'Memproses...' : 'Masuk ke Sistem' }}
        </button>
      </form>

      <!-- Quick Demo Login Helpers -->
      <div class="pt-4 border-t border-slate-700/60 space-y-2">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Demo Quick Login:</p>
        <div class="grid grid-cols-2 gap-2">
          <button
            type="button"
            @click="fillDemo('admin@simklinik.com')"
            class="text-left bg-slate-900/50 hover:bg-slate-700/50 border border-slate-700/50 rounded-lg p-2 transition-colors"
          >
            <p class="text-xs font-semibold text-emerald-400">Administrator</p>
            <p class="text-[10px] text-slate-400 truncate">admin@simklinik.com</p>
          </button>
          <button
            type="button"
            @click="fillDemo('kasir@simklinik.com')"
            class="text-left bg-slate-900/50 hover:bg-slate-700/50 border border-slate-700/50 rounded-lg p-2 transition-colors"
          >
            <p class="text-xs font-semibold text-blue-400">Kasir Klinik</p>
            <p class="text-[10px] text-slate-400 truncate">kasir@simklinik.com</p>
          </button>
        </div>
      </div>

      <div class="text-center pt-2">
        <p class="text-xs text-slate-400">
          Belum memiliki akun?
          <Link :href="route('register')" class="text-emerald-400 font-semibold hover:underline ms-1">
            Daftar Akun Baru
          </Link>
        </p>
      </div>
    </div>
  </GuestLayout>
</template>
