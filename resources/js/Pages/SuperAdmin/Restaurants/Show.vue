<template>
  <SuperAdminLayout
    :title="record.name"
    :breadcrumbs="[{ label: 'Site Management', href: route('superadmin.restaurants.index') }, { label: record.name }]"
  >
    <!-- Header -->
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 mb-5">
      <img v-if="record.logo_url" :src="record.logo_url" :alt="`Logo ${record.name}`" class="w-12 h-12 rounded-lg border border-gray-200 bg-white object-contain" />
      <div class="min-w-0">
        <div class="flex items-center gap-3">
          <h2 class="text-xl font-semibold text-gray-900 truncate">{{ record.name }}</h2>
          <Badge :tone="record.is_active ? 'success' : 'neutral'">{{ record.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
        </div>
        <a :href="record.public_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-mono text-gray-500 hover:text-selera-600">
          /r/{{ record.slug }}
          <ArrowTopRightOnSquareIcon class="w-3.5 h-3.5" />
        </a>
      </div>
    </div>

    <!-- Tabs -->
    <nav class="flex gap-6 border-b border-gray-200 mb-6" aria-label="Bagian restoran">
      <Link
        v-for="item in tabs"
        :key="item.key"
        :href="route('superadmin.restaurants.show', { restaurant: record.id, tab: item.key })"
        :only="['tab']"
        preserve-state
        preserve-scroll
        replace
        :aria-current="tab === item.key ? 'page' : undefined"
        :class="[
          'pb-3 -mb-px border-b-2 text-sm font-medium',
          tab === item.key ? 'border-selera-500 text-selera-600' : 'border-transparent text-gray-500 hover:text-gray-700',
        ]"
      >
        {{ item.label }}
      </Link>
    </nav>

    <!-- a. Info -->
    <form v-if="tab === 'info'" class="max-w-3xl space-y-6" @submit.prevent="saveInfo">
      <Card title="Info restoran">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Field id="name" label="Nama restoran" :error="info.errors.name" class="sm:col-span-2">
            <input id="name" v-model="info.name" type="text" required :class="inputClass" />
          </Field>
          <Field id="slug" label="Slug" :error="info.errors.slug" class="sm:col-span-2" hint="Huruf kecil, angka, dan tanda hubung.">
            <input id="slug" v-model="info.slug" type="text" required :class="[inputClass, 'font-mono']" />
          </Field>
          <div v-if="slugChanged" class="sm:col-span-2 flex gap-3 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800" role="alert">
            <ExclamationTriangleIcon class="w-5 h-5 shrink-0" />
            <p>Link <span class="font-mono">/r/{{ record.slug }}</span> lama akan mati, QR meja tidak terpengaruh.</p>
          </div>
          <Field id="tagline" label="Tagline" :error="info.errors.tagline" optional class="sm:col-span-2">
            <input id="tagline" v-model="info.tagline" type="text" :class="inputClass" />
          </Field>
          <Field id="address" label="Alamat" :error="info.errors.address" optional>
            <input id="address" v-model="info.address" type="text" :class="inputClass" />
          </Field>
          <Field id="phone" label="Telepon" :error="info.errors.phone" optional>
            <input id="phone" v-model="info.phone" type="tel" :class="inputClass" />
          </Field>
        </div>
      </Card>

      <Card title="Jam buka">
        <div class="space-y-2">
          <div v-for="(row, index) in info.opening_hours" :key="index">
            <div class="flex gap-2">
              <input v-model="row.day" type="text" placeholder="Senin-Jumat" aria-label="Hari" required :class="inputClass" />
              <input v-model="row.hours" type="text" placeholder="09:00 - 21:00" aria-label="Jam" required :class="inputClass" />
              <button type="button" class="px-3 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50" aria-label="Hapus baris" @click="info.opening_hours.splice(index, 1)">
                <XMarkIcon class="w-4 h-4" />
              </button>
            </div>
            <p v-if="rowError(index)" class="mt-1 text-xs text-selera-700">{{ rowError(index) }}</p>
          </div>
          <p v-if="!info.opening_hours.length" class="text-sm text-gray-500">Belum ada jam buka.</p>
        </div>
        <button type="button" class="mt-3 text-sm font-medium text-selera-600 hover:text-selera-700" @click="info.opening_hours.push({ day: '', hours: '' })">
          + Tambah baris
        </button>
      </Card>

      <Card title="Logo" description="JPG, PNG, atau WebP, maksimal 1 MB.">
        <div class="flex items-center gap-4">
          <div class="w-16 h-16 rounded-lg border border-gray-200 bg-surface flex items-center justify-center overflow-hidden">
            <img v-if="logoPreview || record.logo_url" :src="logoPreview || record.logo_url" alt="" class="w-full h-full object-contain" />
            <PhotoIcon v-else class="w-6 h-6 text-gray-300" />
          </div>
          <div>
            <label for="logo" class="inline-block cursor-pointer px-3 py-1.5 text-sm font-medium rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50">
              Pilih file
            </label>
            <input id="logo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickLogo" />
            <p v-if="info.logo" class="mt-1 text-xs text-gray-500">{{ info.logo.name }}</p>
            <p v-if="info.errors.logo" class="mt-1 text-xs text-selera-700">{{ info.errors.logo }}</p>
          </div>
        </div>
      </Card>

      <div class="flex justify-end">
        <button type="submit" :disabled="info.processing" class="px-4 py-2 bg-selera-600 hover:bg-selera-700 disabled:opacity-60 text-white text-sm font-semibold rounded-lg">
          {{ info.processing ? 'Menyimpan...' : 'Simpan perubahan' }}
        </button>
      </div>
    </form>

    <!-- b. Owner account -->
    <div v-else-if="tab === 'owner'" class="max-w-3xl space-y-6">
      <p v-if="!owner" class="bg-white rounded-xl border border-gray-200 p-5 text-sm text-gray-500">Restoran ini belum punya akun owner.</p>

      <template v-else>
        <form @submit.prevent="saveOwner">
          <Card title="Akun owner" description="Dipakai owner untuk masuk ke panel restoran.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <Field id="owner_name" label="Nama" :error="ownerForm.errors.name">
                <input id="owner_name" v-model="ownerForm.name" type="text" required :class="inputClass" />
              </Field>
              <Field id="owner_email" label="Email" :error="ownerForm.errors.email">
                <input id="owner_email" v-model="ownerForm.email" type="email" required :class="inputClass" />
              </Field>
            </div>
            <div class="mt-5 flex justify-end">
              <button type="submit" :disabled="ownerForm.processing || !ownerForm.isDirty" class="px-4 py-2 bg-selera-600 hover:bg-selera-700 disabled:opacity-60 text-white text-sm font-semibold rounded-lg">
                {{ ownerForm.processing ? 'Menyimpan...' : 'Simpan' }}
              </button>
            </div>
          </Card>
        </form>

        <Card title="Reset password" description="Membuat password acak baru. Password lama tidak bisa dipakai lagi.">
          <div v-if="newPassword" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4">
            <p class="text-sm text-green-800">Password baru untuk {{ owner.email }}. Sampaikan ke owner; password ini hanya ditampilkan sekali.</p>
            <div class="mt-2 flex items-center gap-2">
              <code class="flex-1 px-3 py-2 rounded-lg bg-white border border-green-200 font-mono text-sm text-gray-900 select-all">{{ newPassword }}</code>
              <button type="button" class="px-3 py-2 text-sm font-medium rounded-lg border border-green-300 text-green-800 hover:bg-green-100" @click="copyPassword">
                {{ copied ? 'Tersalin' : 'Salin' }}
              </button>
            </div>
          </div>
          <button type="button" class="px-4 py-2 text-sm font-semibold rounded-lg border border-selera-300 text-selera-700 hover:bg-selera-50" @click="confirming = 'reset'">
            Reset password
          </button>
        </Card>
      </template>
    </div>

    <!-- c. Status -->
    <div v-else-if="tab === 'status'" class="max-w-3xl">
      <Card title="Status restoran">
        <div class="flex items-start gap-4">
          <Badge :tone="record.is_active ? 'success' : 'neutral'">{{ record.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
          <p class="text-sm text-gray-600">
            <template v-if="record.is_active">
              Restoran menerima pesanan. Jika dinonaktifkan, halaman publik dan QR meja menampilkan
              "sedang tidak menerima pesanan". Owner tetap bisa login ke panelnya.
            </template>
            <template v-else>
              Halaman publik dan QR meja menampilkan "sedang tidak menerima pesanan". Owner tetap bisa login.
              Aktifkan kembali agar pelanggan bisa memesan.
            </template>
          </p>
        </div>
        <div class="mt-5 flex justify-end">
          <button
            v-if="record.is_active"
            type="button"
            class="px-4 py-2 text-sm font-semibold rounded-lg border border-selera-300 text-selera-700 hover:bg-selera-50"
            @click="confirming = 'deactivate'"
          >
            Nonaktifkan restoran
          </button>
          <button v-else type="button" class="px-4 py-2 bg-selera-600 hover:bg-selera-700 text-white text-sm font-semibold rounded-lg" @click="confirming = 'activate'">
            Aktifkan restoran
          </button>
        </div>
      </Card>
    </div>

    <!-- d. Branding: colours, tab title, logo and favicon seen by customers -->
    <BrandingForm
      v-else-if="tab === 'branding'"
      platform
      :settings="brandingSettings"
      :action="route('superadmin.restaurants.branding', record.id)"
    />

    <!-- Confirmations -->
    <ConfirmDialog :open="confirming === 'reset'" title="Reset password owner?" confirm-label="Reset password" danger :processing="busy" @cancel="confirming = null" @confirm="resetPassword">
      Password {{ owner?.email }} diganti dengan password acak baru. Owner harus memakai password baru itu untuk masuk.
    </ConfirmDialog>
    <ConfirmDialog :open="confirming === 'deactivate'" :title="`Nonaktifkan ${record.name}?`" confirm-label="Nonaktifkan" danger :processing="busy" @cancel="confirming = null" @confirm="setActive(false)">
      Halaman publik <span class="font-mono">/r/{{ record.slug }}</span> dan semua QR meja akan menampilkan "sedang tidak menerima pesanan". Owner tetap bisa login.
    </ConfirmDialog>
    <ConfirmDialog :open="confirming === 'activate'" :title="`Aktifkan ${record.name}?`" confirm-label="Aktifkan" :processing="busy" @cancel="confirming = null" @confirm="setActive(true)">
      Pelanggan bisa membuka halaman publik dan memesan lewat QR meja lagi.
    </ConfirmDialog>
  </SuperAdminLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ArrowTopRightOnSquareIcon, ExclamationTriangleIcon, PhotoIcon, XMarkIcon } from '@heroicons/vue/24/outline'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import Card from '@/Components/SuperAdmin/Card.vue'
import Field from '@/Components/SuperAdmin/Field.vue'
import Badge from '@/Components/SuperAdmin/Badge.vue'
import ConfirmDialog from '@/Components/SuperAdmin/ConfirmDialog.vue'
import BrandingForm from '@/Components/BrandingForm.vue'
import { inputClass } from '@/Components/SuperAdmin/form'

const props = defineProps({
  record: { type: Object, required: true },
  owner: { type: Object, default: null },
  brandingSettings: { type: Object, required: true },
  tab: { type: String, default: 'info' },
})

const tabs = [
  { key: 'info', label: 'Info' },
  { key: 'owner', label: 'Akun owner' },
  { key: 'status', label: 'Status' },
  { key: 'branding', label: 'Branding' },
]

// ── Info ──────────────────────────────────────────────────────────────────────
const info = useForm({
  name: props.record.name,
  slug: props.record.slug,
  tagline: props.record.tagline ?? '',
  address: props.record.address ?? '',
  phone: props.record.phone ?? '',
  opening_hours: props.record.opening_hours.map((row) => ({ ...row })),
  logo: null,
})

const slugChanged = computed(() => info.slug.trim() !== props.record.slug)
const logoPreview = ref(null)

function pickLogo(event) {
  const file = event.target.files?.[0] ?? null
  info.logo = file
  if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
  logoPreview.value = file ? URL.createObjectURL(file) : null
}

onBeforeUnmount(() => {
  if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
})

function rowError(index) {
  return info.errors[`opening_hours.${index}.day`] ?? info.errors[`opening_hours.${index}.hours`]
}

function saveInfo() {
  // PHP only reads file uploads from POST, so the PUT is spoofed.
  info
    .transform((data) => ({ ...data, _method: 'put' }))
    .post(route('superadmin.restaurants.update', props.record.id), {
      preserveScroll: true,
      onSuccess: () => {
        info.logo = null
        logoPreview.value = null
        info.defaults()
      },
    })
}

// ── Owner ─────────────────────────────────────────────────────────────────────
const ownerForm = useForm({
  name: props.owner?.name ?? '',
  email: props.owner?.email ?? '',
})

function saveOwner() {
  ownerForm.put(route('superadmin.restaurants.owner.update', props.record.id), {
    preserveScroll: true,
    onSuccess: () => ownerForm.defaults(),
  })
}

const page = usePage()
const newPassword = computed(() => page.props.flash?.new_password)
const copied = ref(false)

async function copyPassword() {
  await navigator.clipboard?.writeText(newPassword.value)
  copied.value = true
  setTimeout(() => (copied.value = false), 2000)
}

// ── Confirmed actions ─────────────────────────────────────────────────────────
const confirming = ref(null)
const busy = ref(false)

const finish = {
  preserveScroll: true,
  onStart: () => (busy.value = true),
  onFinish: () => {
    busy.value = false
    confirming.value = null
  },
}

function resetPassword() {
  router.post(route('superadmin.restaurants.owner.reset-password', props.record.id), {}, finish)
}

function setActive(isActive) {
  router.patch(route('superadmin.restaurants.status', props.record.id), { is_active: isActive }, finish)
}
</script>
