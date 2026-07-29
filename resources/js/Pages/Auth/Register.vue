<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue'
import InputError from '@/Components/InputError.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

const submit = () => {
  form.post(route('register'), {
    onFinish: () => form.reset('password', 'password_confirmation'),
  })
}
</script>

<template>
  <GuestLayout>
    <Head title="Daftar Akun Baru - SIMKLINIK" />

    <div class="space-y-6">
      <div class="space-y-1">
        <h2 class="text-xl font-bold text-white">Daftar Akun Baru</h2>
        <p class="text-xs text-slate-400">Buat akun untuk mengakses aplikasi sistem manajemen klinik Warno Husada.</p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label for="name" class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap *</label>
          <input
            id="name"
            type="text"
            v-model="form.name"
            required
            autofocus
            autocomplete="name"
            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
            placeholder="Dr. Ahmad Subagyo"
          />
          <InputError class="mt-1" :message="form.errors.name" />
        </div>

        <div>
          <label for="email" class="block text-xs font-medium text-slate-300 mb-1">Alamat Email *</label>
          <input
            id="email"
            type="email"
            v-model="form.email"
            required
            autocomplete="username"
            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
            placeholder="nama@simklinik.com"
          />
          <InputError class="mt-1" :message="form.errors.email" />
        </div>

        <div>
          <label for="password" class="block text-xs font-medium text-slate-300 mb-1">Kata Sandi *</label>
          <input
            id="password"
            type="password"
            v-model="form.password"
            required
            autocomplete="new-password"
            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
            placeholder="Minimal 8 karakter"
          />
          <InputError class="mt-1" :message="form.errors.password" />
        </div>

        <div>
          <label for="password_confirmation" class="block text-xs font-medium text-slate-300 mb-1">Konfirmasi Kata Sandi *</label>
          <input
            id="password_confirmation"
            type="password"
            v-model="form.password_confirmation"
            required
            autocomplete="new-password"
            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
            placeholder="Ulangi kata sandi"
          />
          <InputError class="mt-1" :message="form.errors.password_confirmation" />
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="w-full bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-semibold py-3 px-4 rounded-xl shadow-lg shadow-emerald-600/20 hover:shadow-emerald-500/30 transition-all duration-200 text-sm disabled:opacity-50 mt-2"
        >
          {{ form.processing ? 'Mendaftarkan...' : 'Daftar Akun Sekarang' }}
        </button>
      </form>

      <div class="text-center pt-2">
        <p class="text-xs text-slate-400">
          Sudah memiliki akun?
          <Link :href="route('login')" class="text-emerald-400 font-semibold hover:underline ms-1">
            Masuk Disini
          </Link>
        </p>
      </div>
    </div>
  </GuestLayout>
</template>
