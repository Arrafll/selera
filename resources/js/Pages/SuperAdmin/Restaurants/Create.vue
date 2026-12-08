<template>
  <SuperAdminLayout
    title="Tambah restoran"
    :breadcrumbs="[{ label: 'Site Management', href: route('superadmin.restaurants.index') }, { label: 'Tambah restoran' }]"
  >
    <form class="max-w-3xl space-y-6" @submit.prevent="submit">
      <Card title="Info restoran" description="Bisa dilengkapi lagi nanti di halaman detail.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Field id="name" label="Nama restoran" :error="form.errors.name" class="sm:col-span-2">
            <input id="name" v-model="form.name" type="text" required autocomplete="off" :class="inputClass" @input="syncSlug" />
          </Field>
          <Field id="slug" label="Slug" :error="form.errors.slug" class="sm:col-span-2"
            :hint="`Alamat publik: ${origin}/r/${form.slug || 'slug'}. Huruf kecil, angka, dan tanda hubung.`">
            <input id="slug" v-model="form.slug" type="text" required autocomplete="off" :class="[inputClass, 'font-mono']" @input="slugTouched = true" />
          </Field>
          <Field id="tagline" label="Tagline" :error="form.errors.tagline" optional class="sm:col-span-2">
            <input id="tagline" v-model="form.tagline" type="text" :class="inputClass" />
          </Field>
          <Field id="address" label="Alamat" :error="form.errors.address" optional>
            <input id="address" v-model="form.address" type="text" :class="inputClass" />
          </Field>
          <Field id="phone" label="Telepon" :error="form.errors.phone" optional>
            <input id="phone" v-model="form.phone" type="tel" :class="inputClass" />
          </Field>
        </div>
      </Card>

      <Card title="Akun owner" description="Owner masuk lewat halaman login yang sama dan langsung ke panel restorannya.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Field id="owner_name" label="Nama" :error="form.errors.owner_name">
            <input id="owner_name" v-model="form.owner_name" type="text" required autocomplete="off" :class="inputClass" />
          </Field>
          <Field id="owner_email" label="Email" :error="form.errors.owner_email">
            <input id="owner_email" v-model="form.owner_email" type="email" required autocomplete="off" :class="inputClass" />
          </Field>
          <Field id="owner_password" label="Password" :error="form.errors.owner_password" hint="Minimal 8 karakter." class="sm:col-span-2">
            <input id="owner_password" v-model="form.owner_password" type="password" required minlength="8" autocomplete="new-password" :class="inputClass" />
          </Field>
        </div>
      </Card>

      <div class="flex justify-end gap-3">
        <Link :href="route('superadmin.restaurants.index')" class="px-4 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100">Batal</Link>
        <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-selera-600 hover:bg-selera-700 disabled:opacity-60 text-white text-sm font-semibold rounded-lg">
          {{ form.processing ? 'Menyimpan...' : 'Simpan restoran' }}
        </button>
      </div>
    </form>
  </SuperAdminLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import Card from '@/Components/SuperAdmin/Card.vue'
import Field from '@/Components/SuperAdmin/Field.vue'
import { inputClass, slugify } from '@/Components/SuperAdmin/form'

const origin = window.location.origin

const form = useForm({
  name: '',
  slug: '',
  tagline: '',
  address: '',
  phone: '',
  owner_name: '',
  owner_email: '',
  owner_password: '',
})

// The slug follows the name until it is edited by hand.
const slugTouched = ref(false)

function syncSlug() {
  if (!slugTouched.value) form.slug = slugify(form.name)
}

function submit() {
  form.post(route('superadmin.restaurants.store'), {
    onError: () => form.reset('owner_password'),
  })
}
</script>
