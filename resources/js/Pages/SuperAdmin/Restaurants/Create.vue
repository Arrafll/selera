<template>
  <SuperAdminLayout
    title="Tambah restoran"
    :breadcrumbs="[{ label: 'Site Management', href: route('superadmin.restaurants.index') }, { label: 'Tambah restoran' }]"
  >
    <PageHeader title="Tambah restoran" subtitle="Daftarkan restoran beserta akun owner-nya. Bagian opsional bisa dilengkapi nanti di halaman detail." />

    <form class="w-full space-y-6" @submit.prevent="submit">
      <!-- a. Info -->
      <Panel title="Info restoran">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Field id="name" label="Nama restoran" :error="form.errors.name" class="sm:col-span-2">
            <input id="name" v-model="form.name" type="text" required autocomplete="off" :class="inputClass" @input="syncSlug" />
          </Field>
          <Field id="slug" label="Slug" :error="form.errors.slug" class="sm:col-span-2"
            :hint="`Alamat publik: ${origin}/r/${form.slug || 'slug'}. Huruf kecil, angka, dan tanda hubung.`">
            <input id="slug" v-model="form.slug" type="text" required autocomplete="off" :class="inputClass" @input="slugTouched = true" />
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
      </Panel>

      <Panel title="Jam buka" subtitle="Opsional.">
        <div class="space-y-2">
          <div v-for="(row, index) in form.opening_hours" :key="index">
            <div class="flex gap-2">
              <input v-model="row.day" type="text" placeholder="Senin-Jumat" aria-label="Hari" required :class="inputClass" />
              <input v-model="row.hours" type="text" placeholder="09:00 - 21:00" aria-label="Jam" required :class="inputClass" />
              <Button variant="secondary" class="w-11 shrink-0 !px-0" aria-label="Hapus baris" @click="form.opening_hours.splice(index, 1)">
                <XMarkIcon class="w-4 h-4" />
              </Button>
            </div>
            <p v-if="rowError(index)" class="mt-1 text-xs text-selera-700">{{ rowError(index) }}</p>
          </div>
          <p v-if="!form.opening_hours.length" class="text-sm text-ink-muted">Belum ada jam buka.</p>
        </div>
        <Button variant="ghost" class="mt-3" @click="form.opening_hours.push({ day: '', hours: '' })">
          + Tambah baris
        </Button>
      </Panel>

      <Panel title="Logo" subtitle="Opsional. JPG, PNG, atau WebP, maksimal 1 MB.">
        <div class="flex items-center gap-4">
          <div class="w-16 h-16 rounded-lg border border-line bg-surface flex items-center justify-center overflow-hidden">
            <img v-if="previews.logo" :src="previews.logo" alt="" class="w-full h-full object-contain" />
            <PhotoIcon v-else class="w-6 h-6 text-gray-300" />
          </div>
          <div>
            <Button as="label" variant="secondary" for="logo">Pilih file</Button>
            <input id="logo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick('logo', $event)" />
            <p v-if="form.logo" class="mt-1 text-xs text-ink-muted">{{ form.logo.name }}</p>
            <p v-if="form.errors.logo" class="mt-1 text-xs text-selera-700">{{ form.errors.logo }}</p>
          </div>
        </div>
      </Panel>

      <!-- b. Owner account -->
      <Panel title="Akun owner" subtitle="Owner masuk lewat halaman login yang sama dan langsung ke panel restorannya.">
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
      </Panel>

      <!-- c. Branding -->
      <Panel title="Branding" subtitle="Opsional. Tanpa diubah, restoran memakai warna Selera.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Field id="primary_color" label="Warna utama" :error="form.errors.primary_color" optional>
            <div class="flex gap-2">
              <input type="color" :value="validColor ? form.primary_color : defaultColor" aria-label="Pilih warna" class="h-11 w-14 shrink-0 rounded-xl border border-gray-300" @input="form.primary_color = $event.target.value" />
              <input id="primary_color" v-model.trim="form.primary_color" type="text" maxlength="7" :placeholder="defaultColor" :class="inputClass" />
            </div>
            <p v-if="validColor && !form.errors.primary_color" :class="['mt-1 text-xs', readable ? 'text-ink-muted' : 'text-selera-700']">
              Kontras dengan teks putih {{ contrastLabel }}:1<span v-if="!readable"> — minimal 4.5:1, pilih warna lebih gelap.</span>
            </p>
          </Field>
          <Field id="meta_title" label="Judul tab browser" :error="form.errors.meta_title" optional hint="Kosongkan untuk memakai nama restoran.">
            <input id="meta_title" v-model="form.meta_title" type="text" maxlength="70" :placeholder="form.name" :class="inputClass" />
          </Field>
          <Field id="favicon" label="Favicon" :error="form.errors.favicon" optional hint="PNG atau ICO, maksimal 1 MB. Kosongkan untuk memakai logo." class="sm:col-span-2">
            <div class="flex items-center gap-3">
              <Button as="label" variant="secondary" for="favicon">Pilih file</Button>
              <input id="favicon" type="file" accept=".png,.ico" class="sr-only" @change="pick('favicon', $event)" />
              <span v-if="form.favicon" class="text-xs text-ink-muted">{{ form.favicon.name }}</span>
            </div>
          </Field>
        </div>

        <!-- Preview -->
        <div class="mt-5 border border-line rounded-xl overflow-hidden">
          <div class="flex items-center gap-2 px-3 py-2 bg-surface text-xs text-ink-muted">
            <img v-if="previews.favicon || previews.logo" :src="previews.favicon || previews.logo" alt="" class="h-4 w-4 object-contain" />
            <span class="truncate">{{ form.meta_title || form.name || 'Nama restoran' }}</span>
          </div>
          <div class="flex items-center gap-3 px-3 py-3 text-white" :style="{ backgroundColor: previewColor }">
            <img v-if="previews.logo" :src="previews.logo" alt="" class="h-10 w-10 rounded-full bg-white object-contain p-0.5" />
            <span class="font-bold">{{ form.name || 'Nama restoran' }}</span>
          </div>
          <div class="p-3">
            <span class="inline-block text-white text-sm font-semibold px-4 py-2 rounded-xl" :style="{ backgroundColor: previewColor }">Pesan Sekarang</span>
          </div>
        </div>
      </Panel>

      <div class="flex justify-end gap-3">
        <Button variant="ghost" :href="route('superadmin.restaurants.index')">Batal</Button>
        <Button type="submit" :disabled="form.processing || (validColor && !readable)">{{ form.processing ? 'Menyimpan...' : 'Simpan restoran' }}</Button>
      </div>
    </form>
  </SuperAdminLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { PhotoIcon, XMarkIcon } from '@heroicons/vue/24/outline'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import Panel from '@/Components/SuperAdmin/Panel.vue'
import PageHeader from '@/Components/SuperAdmin/PageHeader.vue'
import Button from '@/Components/SuperAdmin/Button.vue'
import Field from '@/Components/SuperAdmin/Field.vue'
import { HEX_PATTERN, contrastWithWhite, inputClass, slugify } from '@/Components/SuperAdmin/form'

const props = defineProps({
  defaultColor: { type: String, required: true },
})

const origin = window.location.origin

const form = useForm({
  name: '',
  slug: '',
  tagline: '',
  address: '',
  phone: '',
  opening_hours: [],
  logo: null,
  owner_name: '',
  owner_email: '',
  owner_password: '',
  primary_color: props.defaultColor,
  meta_title: '',
  favicon: null,
})

// The slug follows the name until it is edited by hand.
const slugTouched = ref(false)

function syncSlug() {
  if (!slugTouched.value) form.slug = slugify(form.name)
}

function rowError(index) {
  return form.errors[`opening_hours.${index}.day`] ?? form.errors[`opening_hours.${index}.hours`]
}

// ── Uploads ───────────────────────────────────────────────────────────────────
const previews = reactive({ logo: null, favicon: null })

function pick(key, event) {
  const file = event.target.files?.[0] ?? null
  form[key] = file
  if (previews[key]) URL.revokeObjectURL(previews[key])
  previews[key] = file ? URL.createObjectURL(file) : null
}

onBeforeUnmount(() => Object.values(previews).forEach((url) => url && URL.revokeObjectURL(url)))

// ── Colour ────────────────────────────────────────────────────────────────────
// An empty field is fine: the server falls back to the default colour.
const validColor = computed(() => HEX_PATTERN.test(form.primary_color))
const contrast = computed(() => contrastWithWhite(form.primary_color))
const contrastLabel = computed(() => (Math.floor(contrast.value * 100) / 100).toFixed(2))
const readable = computed(() => contrast.value >= 4.5)
const previewColor = computed(() => (validColor.value ? form.primary_color : props.defaultColor))

function submit() {
  form.post(route('superadmin.restaurants.store'), {
    onError: () => form.reset('owner_password'),
  })
}
</script>
