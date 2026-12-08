<template>
  <SuperAdminLayout title="Tambah Restoran">
    <form @submit.prevent="submit" class="bg-white rounded-2xl shadow-sm p-6 space-y-4 max-w-xl">
      <div v-for="field in fields" :key="field.key">
        <h2 v-if="field.heading" class="text-sm font-semibold text-gray-800 mb-3 pt-2">{{ field.heading }}</h2>
        <label :for="field.key" class="block text-sm font-medium text-gray-700 mb-1">{{ field.label }}</label>
        <input
          :id="field.key"
          v-model="form[field.key]"
          :type="field.type ?? 'text'"
          :autocomplete="field.type === 'password' ? 'new-password' : 'off'"
          class="w-full border border-gray-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"
          required
        />
        <p v-if="field.hint" class="text-gray-400 text-xs mt-1">{{ field.hint }}</p>
        <p v-if="form.errors[field.key]" class="text-red-500 text-xs mt-1">{{ form.errors[field.key] }}</p>
      </div>

      <div class="flex gap-3 pt-2">
        <Link :href="route('superadmin.restaurants.index')" class="flex-1 text-center py-2 border border-gray-300 text-gray-600 rounded-xl text-sm hover:bg-gray-50">Batal</Link>
        <button type="submit" :disabled="form.processing" class="flex-1 py-2 bg-brand-700 hover:bg-brand-600 disabled:opacity-60 text-white rounded-xl text-sm font-semibold">
          {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
        </button>
      </div>
    </form>
  </SuperAdminLayout>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'

const form = useForm({
  name: '',
  slug: '',
  owner_name: '',
  owner_email: '',
  owner_password: '',
})

const fields = [
  { key: 'name', label: 'Nama Restoran', heading: 'Restoran' },
  { key: 'slug', label: 'Slug', hint: 'Dipakai di alamat /r/slug. Huruf kecil, angka, dan tanda hubung.' },
  { key: 'owner_name', label: 'Nama Owner', heading: 'Akun Owner' },
  { key: 'owner_email', label: 'Email', type: 'email' },
  { key: 'owner_password', label: 'Password', type: 'password', hint: 'Minimal 8 karakter.' },
]

function submit() {
  form.post(route('superadmin.restaurants.store'))
}
</script>
