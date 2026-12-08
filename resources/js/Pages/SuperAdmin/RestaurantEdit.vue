<template>
  <SuperAdminLayout :title="`Edit ${record.name}`">
    <form @submit.prevent="submit" class="bg-white rounded-2xl shadow-sm p-6 space-y-4 max-w-xl">
      <div v-for="field in fields" :key="field.key">
        <label :for="field.key" class="block text-sm font-medium text-gray-700 mb-1">{{ field.label }}</label>
        <input :id="field.key" v-model="form[field.key]" type="text" :required="field.required" :class="inputClass" />
        <p v-if="form.errors[field.key]" class="text-red-500 text-xs mt-1">{{ form.errors[field.key] }}</p>
      </div>

      <div>
        <p class="block text-sm font-medium text-gray-700 mb-1">Jam Buka</p>
        <div v-for="(row, index) in form.opening_hours" :key="index" class="mb-2">
          <div class="flex gap-2">
            <input v-model="row.day" type="text" placeholder="Senin-Jumat" aria-label="Hari" required :class="inputClass" />
            <input v-model="row.hours" type="text" placeholder="09:00 - 21:00" aria-label="Jam" required :class="inputClass" />
            <button type="button" @click="form.opening_hours.splice(index, 1)" class="px-3 border border-red-300 text-red-600 rounded-xl text-sm hover:bg-red-50">Hapus</button>
          </div>
          <p v-if="rowError(index)" class="text-red-500 text-xs mt-1">{{ rowError(index) }}</p>
        </div>
        <button type="button" @click="form.opening_hours.push({ day: '', hours: '' })" class="text-sm text-brand-700 font-medium">+ Tambah baris</button>
      </div>

      <div class="flex gap-3 pt-2">
        <Link :href="route('superadmin.restaurants.index')" class="flex-1 text-center py-2 border border-gray-300 text-gray-600 rounded-xl text-sm hover:bg-gray-50">Kembali</Link>
        <button type="submit" :disabled="form.processing" class="flex-1 py-2 bg-brand-700 hover:bg-brand-600 disabled:opacity-60 text-white rounded-xl text-sm font-semibold">
          {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
        </button>
      </div>
    </form>

    <BrandingForm class="mt-6" :settings="brandingSettings" :action="route('superadmin.restaurants.branding', record.id)" />
  </SuperAdminLayout>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import BrandingForm from '@/Components/BrandingForm.vue'

const props = defineProps({
  record: { type: Object, required: true },
  brandingSettings: { type: Object, required: true },
})

const inputClass = 'w-full border border-gray-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500'

const fields = [
  { key: 'name', label: 'Nama Restoran', required: true },
  { key: 'slug', label: 'Slug', required: true },
  { key: 'tagline', label: 'Tagline' },
  { key: 'address', label: 'Alamat' },
  { key: 'phone', label: 'Telepon' },
]

const form = useForm({
  name: props.record.name,
  slug: props.record.slug,
  tagline: props.record.tagline ?? '',
  address: props.record.address ?? '',
  phone: props.record.phone ?? '',
  opening_hours: props.record.opening_hours.map((row) => ({ ...row })),
})

function rowError(index) {
  return form.errors[`opening_hours.${index}.day`] ?? form.errors[`opening_hours.${index}.hours`]
}

function submit() {
  // PHP only reads file uploads from POST, so the PUT is spoofed.
  form
    .transform((data) => ({ ...data, _method: 'put' }))
    .post(route('superadmin.restaurants.update', props.record.id), {
      preserveScroll: true,
    })
}
</script>
