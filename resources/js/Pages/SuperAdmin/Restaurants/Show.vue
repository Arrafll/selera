<template>
  <SuperAdminLayout
    :title="record.name"
    :breadcrumbs="[{ label: 'Site Management', href: route('superadmin.restaurants.index') }, { label: record.name }]"
  >
    <PageHeader :title="record.name">
      <template v-if="record.logo_url" #leading>
        <img :src="record.logo_url" :alt="`Logo ${record.name}`" class="w-14 h-14 shrink-0 rounded-xl border border-line bg-white object-contain" />
      </template>
      <template #badge>
        <Badge :variant="record.is_active ? 'ok' : 'neutral'">{{ record.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
      </template>
      <template #subtitle>
        <a :href="record.public_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 hover:text-selera-600">
          /r/{{ record.slug }}
          <ArrowTopRightOnSquareIcon class="w-3.5 h-3.5" />
        </a>
      </template>
    </PageHeader>

    <!-- Tabs -->
    <nav class="flex gap-6 border-b border-line overflow-x-auto" aria-label="Bagian restoran">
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
          'h-11 shrink-0 flex items-center border-b-2 font-display text-sm font-bold',
          tab === item.key ? 'border-selera-600 text-selera-600' : 'border-transparent text-ink-muted hover:text-ink',
        ]"
      >
        {{ item.label }}
      </Link>
    </nav>

    <!-- a. Info -->
    <form v-if="tab === 'info'" class="w-full space-y-6" @submit.prevent="saveInfo">
      <Panel title="Info restoran">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Field id="name" label="Nama restoran" :error="info.errors.name" class="sm:col-span-2">
            <input id="name" v-model="info.name" type="text" required :class="inputClass" />
          </Field>
          <Field id="slug" label="Slug" :error="info.errors.slug" class="sm:col-span-2" hint="Huruf kecil, angka, dan tanda hubung.">
            <input id="slug" v-model="info.slug" type="text" required :class="inputClass" />
          </Field>
          <div v-if="slugChanged" class="sm:col-span-2 flex gap-3 rounded-lg border border-warn-bg bg-warn-bg px-4 py-3 text-sm text-warn" role="alert">
            <ExclamationTriangleIcon class="w-5 h-5 shrink-0" />
            <p>Link <span>/r/{{ record.slug }}</span> lama akan mati, QR meja tidak terpengaruh.</p>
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
      </Panel>

      <Panel title="Jam buka">
        <div class="space-y-2">
          <div v-for="(row, index) in info.opening_hours" :key="index">
            <div class="flex gap-2">
              <input v-model="row.day" type="text" placeholder="Senin-Jumat" aria-label="Hari" required :class="inputClass" />
              <input v-model="row.hours" type="text" placeholder="09:00 - 21:00" aria-label="Jam" required :class="inputClass" />
              <Button variant="secondary" class="w-11 shrink-0 !px-0" aria-label="Hapus baris" @click="info.opening_hours.splice(index, 1)">
                <XMarkIcon class="w-4 h-4" />
              </Button>
            </div>
            <p v-if="rowError(index)" class="mt-1 text-xs text-selera-700">{{ rowError(index) }}</p>
          </div>
          <p v-if="!info.opening_hours.length" class="text-sm text-ink-muted">Belum ada jam buka.</p>
        </div>
        <Button variant="ghost" class="mt-3" @click="info.opening_hours.push({ day: '', hours: '' })">
          + Tambah baris
        </Button>
      </Panel>

      <Panel title="Logo" subtitle="JPG, PNG, atau WebP, maksimal 1 MB.">
        <div class="flex items-center gap-4">
          <div class="w-16 h-16 rounded-lg border border-line bg-surface flex items-center justify-center overflow-hidden">
            <img v-if="logoPreview || record.logo_url" :src="logoPreview || record.logo_url" alt="" class="w-full h-full object-contain" />
            <PhotoIcon v-else class="w-6 h-6 text-gray-300" />
          </div>
          <div>
            <Button as="label" variant="secondary" for="logo">Pilih file</Button>
            <input id="logo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickLogo" />
            <p v-if="info.logo" class="mt-1 text-xs text-ink-muted">{{ info.logo.name }}</p>
            <p v-if="info.errors.logo" class="mt-1 text-xs text-selera-700">{{ info.errors.logo }}</p>
          </div>
        </div>
      </Panel>

      <!-- The status is shown in the header; switching it always asks first. -->
      <div class="flex items-center justify-end gap-3">
        <Button v-if="record.is_active" variant="warning" @click="confirming = 'deactivate'">Nonaktifkan restoran</Button>
        <Button v-else variant="secondary" @click="confirming = 'activate'">Aktifkan restoran</Button>
        <Button type="submit" :disabled="info.processing">
          {{ info.processing ? 'Menyimpan...' : 'Simpan perubahan' }}
        </Button>
      </div>
    </form>

    <!-- b. Owner account -->
    <div v-else-if="tab === 'owner'" class="w-full space-y-6">
      <Panel v-if="!owner">
        <EmptyState :icon="UserIcon" message="Restoran ini belum punya akun owner." />
      </Panel>

      <template v-else>
        <form @submit.prevent="saveOwner">
          <Panel title="Akun owner" subtitle="Dipakai owner untuk masuk ke panel restoran.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <Field id="owner_name" label="Nama" :error="ownerForm.errors.name">
                <input id="owner_name" v-model="ownerForm.name" type="text" required :class="inputClass" />
              </Field>
              <Field id="owner_email" label="Email" :error="ownerForm.errors.email">
                <input id="owner_email" v-model="ownerForm.email" type="email" required :class="inputClass" />
              </Field>
            </div>
            <div class="mt-5 flex justify-end">
              <Button type="submit" :disabled="ownerForm.processing || !ownerForm.isDirty">
                {{ ownerForm.processing ? 'Menyimpan...' : 'Simpan' }}
              </Button>
            </div>
          </Panel>
        </form>

        <Panel title="Reset password" subtitle="Membuat password acak baru. Password lama tidak bisa dipakai lagi.">
          <div v-if="newPassword" class="mb-4 rounded-lg border border-ok-bg bg-ok-bg p-4">
            <p class="text-sm text-ok">Password baru untuk {{ owner.email }}. Sampaikan ke owner; password ini hanya ditampilkan sekali.</p>
            <div class="mt-2 flex items-center gap-2">
              <code class="flex-1 px-3 py-2 rounded-lg bg-white border border-line font-mono text-sm text-ink select-all">{{ newPassword }}</code>
              <Button variant="secondary" @click="copyPassword">
                {{ copied ? 'Tersalin' : 'Salin' }}
              </Button>
            </div>
          </div>
          <Button variant="danger" @click="confirming = 'reset'">Reset password</Button>
        </Panel>
      </template>
    </div>

    <!-- c. Branding: colours, tab title, logo and favicon seen by customers -->
    <BrandingForm
      v-else-if="tab === 'branding'"
      platform
      :settings="brandingSettings"
      :action="route('superadmin.restaurants.branding', record.id)"
    />

    <!-- d. Chatbot: quota and usage totals (never the customers' questions) -->
    <div v-else-if="tab === 'chatbot'" class="w-full space-y-6">
      <StatGroup>
        <StatItem
          :label="`Pesan ${chatbot.usage_days} hari terakhir`"
          :value="number(chatbot.usage.messages)"
        />
        <StatItem
          label="Total token"
          :value="number(chatbot.usage.total_tokens)"
          :sublabel="`${number(chatbot.usage.input_tokens)} input · ${number(chatbot.usage.output_tokens)} output`"
        />
        <StatItem
          label="Estimasi biaya"
          :value="usd(chatbot.usage.cost_usd)"
          :sublabel="`$${chatbot.prices.input_per_million}/1 jt input · $${chatbot.prices.output_per_million}/1 jt output`"
          emphasis
        />
        <StatItem
          label="Status di restoran"
          :value="chatbot.enabled ? 'Aktif' : 'Nonaktif'"
          :sublabel="`Label tombol: ${chatbot.label}`"
        />
      </StatGroup>

      <form @submit.prevent="saveChatbot">
        <Panel title="Kuota harian" subtitle="Batas pertanyaan per hari untuk semua meja restoran ini. Owner hanya bisa melihatnya.">
          <Field id="chatbot_daily_quota" label="Pertanyaan per hari" :error="chatbotForm.errors.chatbot_daily_quota" hint="0 berarti asisten tidak menjawab sama sekali.">
            <input id="chatbot_daily_quota" v-model.number="chatbotForm.chatbot_daily_quota" type="number" min="0" max="100000" step="1" required :class="inputClass" />
          </Field>
          <div class="mt-5 flex justify-end">
            <Button type="submit" :disabled="chatbotForm.processing || !chatbotForm.isDirty">
              {{ chatbotForm.processing ? 'Menyimpan...' : 'Simpan kuota' }}
            </Button>
          </div>
        </Panel>
      </form>
    </div>

    <!-- Confirmations -->
    <ConfirmDialog :open="confirming === 'reset'" title="Reset password owner?" confirm-label="Reset password" danger :processing="busy" @cancel="confirming = null" @confirm="resetPassword">
      Password {{ owner?.email }} diganti dengan password acak baru. Owner harus memakai password baru itu untuk masuk.
    </ConfirmDialog>
    <ConfirmDialog :open="confirming === 'deactivate'" :title="`Nonaktifkan ${record.name}?`" confirm-label="Nonaktifkan" warning :processing="busy" @cancel="confirming = null" @confirm="setActive(false)">
      Halaman publik <span>/r/{{ record.slug }}</span> dan semua QR meja akan menampilkan "sedang tidak menerima pesanan". Owner tetap bisa login.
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
import { ArrowTopRightOnSquareIcon, ExclamationTriangleIcon, PhotoIcon, UserIcon, XMarkIcon } from '@heroicons/vue/24/outline'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import Panel from '@/Components/SuperAdmin/Panel.vue'
import PageHeader from '@/Components/SuperAdmin/PageHeader.vue'
import Button from '@/Components/SuperAdmin/Button.vue'
import EmptyState from '@/Components/SuperAdmin/EmptyState.vue'
import Field from '@/Components/SuperAdmin/Field.vue'
import Badge from '@/Components/SuperAdmin/Badge.vue'
import ConfirmDialog from '@/Components/SuperAdmin/ConfirmDialog.vue'
import BrandingForm from '@/Components/BrandingForm.vue'
import StatGroup from '@/Components/SuperAdmin/StatGroup.vue'
import StatItem from '@/Components/SuperAdmin/StatItem.vue'
import { inputClass } from '@/Components/SuperAdmin/form'

const props = defineProps({
  record: { type: Object, required: true },
  owner: { type: Object, default: null },
  brandingSettings: { type: Object, required: true },
  chatbot: { type: Object, required: true },
  tab: { type: String, default: 'info' },
})

const tabs = [
  { key: 'info', label: 'Info' },
  { key: 'owner', label: 'Akun owner' },
  { key: 'branding', label: 'Branding' },
  { key: 'chatbot', label: 'Asisten' },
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

// ── Chatbot ───────────────────────────────────────────────────────────────────
const chatbotForm = useForm({
  chatbot_daily_quota: props.chatbot.daily_quota,
})

function saveChatbot() {
  chatbotForm.put(route('superadmin.restaurants.chatbot', props.record.id), {
    preserveScroll: true,
    onSuccess: () => chatbotForm.defaults(),
  })
}

const number = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0)
const usd = (n) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: 4 }).format(n ?? 0)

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
