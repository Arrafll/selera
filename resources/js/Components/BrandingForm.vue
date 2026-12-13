<template>
  <form @submit.prevent="submit" :class="[platform ? 'bg-white rounded-2xl shadow-card p-6 w-full' : 'bg-white rounded-2xl shadow-sm p-6 w-full h-full', 'space-y-4']">
    <h2 :class="platform ? 'font-display text-xl font-extrabold text-ink' : 'text-sm font-semibold text-gray-800'">Branding</h2>

    <div>
      <label for="primary_color" class="block text-sm font-medium text-gray-700 mb-1">Warna Utama</label>
      <div class="flex gap-2">
        <input type="color" :value="validColor ? form.primary_color : '#000000'" aria-label="Pilih warna" class="h-10 w-14 border border-gray-300 rounded-lg" @input="form.primary_color = $event.target.value" />
        <input id="primary_color" v-model.trim="form.primary_color" type="text" maxlength="7" placeholder="#1d4ed8" :class="inputClass" required />
      </div>
      <p v-if="validColor" :class="['text-xs mt-1', readable ? 'text-gray-400' : 'text-red-500']">
        Kontras dengan teks putih {{ contrastLabel }}:1
        <span v-if="!readable">— minimal 4.5:1, pilih warna lebih gelap.</span>
      </p>
      <p v-if="form.errors.primary_color" class="text-red-500 text-xs mt-1">{{ form.errors.primary_color }}</p>
    </div>

    <div>
      <label for="meta_title" class="block text-sm font-medium text-gray-700 mb-1">Judul Tab Browser</label>
      <input id="meta_title" v-model="form.meta_title" type="text" maxlength="70" :placeholder="settings.name" :class="inputClass" />
      <p class="text-gray-400 text-xs mt-1">Kosongkan untuk memakai nama restoran.</p>
      <p v-if="form.errors.meta_title" class="text-red-500 text-xs mt-1">{{ form.errors.meta_title }}</p>
    </div>

    <div v-for="upload in uploads" :key="upload.key">
      <label :for="upload.key" class="block text-sm font-medium text-gray-700 mb-1">{{ upload.label }}</label>
      <input :id="upload.key" :key="inputKey" type="file" :accept="upload.accept" class="text-sm" @change="pick(upload.key, $event)" />
      <p class="text-gray-400 text-xs mt-1">{{ upload.hint }}</p>
      <p v-if="form.errors[upload.key]" class="text-red-500 text-xs mt-1">{{ form.errors[upload.key] }}</p>
    </div>

    <!-- Preview -->
    <div class="border border-gray-200 rounded-xl overflow-hidden">
      <div class="flex items-center gap-2 px-3 py-2 bg-gray-100 text-xs text-gray-600">
        <img v-if="faviconPreview" :src="faviconPreview" alt="" class="h-4 w-4 object-contain" />
        <span class="truncate">{{ form.meta_title || settings.name }}</span>
      </div>
      <div class="flex items-center gap-3 px-3 py-3 text-white" :style="{ backgroundColor: previewColor }">
        <img v-if="logoPreview" :src="logoPreview" alt="" class="h-10 w-10 rounded-full bg-white object-contain p-0.5" />
        <span class="font-bold">{{ settings.name }}</span>
      </div>
      <div class="p-3">
        <span class="inline-block text-white text-sm font-semibold px-4 py-2 rounded-xl" :style="{ backgroundColor: previewColor }">Pesan Sekarang</span>
      </div>
    </div>

    <button type="submit" :disabled="form.processing || !readable" :class="[platform ? 'h-12 rounded-full font-display bg-selera-600 hover:bg-selera-700 shadow-cta focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200' : 'bg-brand-700 hover:bg-brand-600 rounded-xl', 'w-full py-2 disabled:opacity-60 text-white text-sm font-semibold']">
      {{ form.processing ? 'Menyimpan...' : 'Simpan Branding' }}
    </button>
  </form>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  settings: { type: Object, required: true },
  action: { type: String, required: true },
  // Super admin panel: platform colours, since no restaurant is active there.
  platform: { type: Boolean, default: false },
})

const inputClass = props.platform
  ? 'w-full h-11 border border-gray-300 rounded-xl px-3 text-sm focus:outline-none focus:ring-2 focus:ring-selera-200 focus:border-selera-400'
  : 'w-full border border-gray-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500'

const uploads = [
  { key: 'logo', label: 'Logo', accept: 'image/jpeg,image/png,image/webp', hint: 'JPG, PNG, atau WEBP, maksimal 1 MB.' },
  { key: 'favicon', label: 'Favicon', accept: '.png,.ico', hint: 'PNG atau ICO, maksimal 1 MB. Kosongkan untuk memakai logo.' },
]

const form = useForm({
  primary_color: props.settings.primary_color,
  meta_title: props.settings.meta_title ?? '',
  logo: null,
  favicon: null,
})

const inputKey = ref(0)
const picked = ref({ logo: null, favicon: null })

const logoPreview = computed(() => picked.value.logo ?? props.settings.logo_url)
// Same order as App\Support\Branding::faviconPath: without a favicon the tab shows the logo.
const faviconPreview = computed(() => picked.value.favicon ?? props.settings.favicon_url ?? logoPreview.value)

function pick(key, event) {
  const file = event.target.files[0] ?? null
  form[key] = file
  picked.value[key] = file ? URL.createObjectURL(file) : null
}

// Same formula as App\Support\Branding; the server has the final say.
const validColor = computed(() => /^#[0-9a-fA-F]{6}$/.test(form.primary_color))
const contrast = computed(() => {
  if (!validColor.value) return 0
  const [r, g, b] = [1, 3, 5].map((i) => {
    const v = parseInt(form.primary_color.slice(i, i + 2), 16) / 255
    return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4
  })
  return 1.05 / (0.2126 * r + 0.7152 * g + 0.0722 * b + 0.05)
})
const contrastLabel = computed(() => (Math.floor(contrast.value * 100) / 100).toFixed(2))
const readable = computed(() => contrast.value >= 4.5)
const previewColor = computed(() => (validColor.value ? form.primary_color : props.settings.primary_color))

function submit() {
  // PHP only reads file uploads from POST, so the PUT is spoofed.
  form
    .transform((data) => ({ ...data, _method: 'put' }))
    .post(props.action, {
      preserveScroll: true,
      onSuccess: () => {
        form.logo = null
        form.favicon = null
        picked.value = { logo: null, favicon: null }
        inputKey.value++
      },
    })
}
</script>
