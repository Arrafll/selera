<template>
  <Head :title="title" />
  <div class="min-h-screen bg-surface font-platform text-ink lg:flex">
    <!-- Backdrop when the sidebar is opened on a small screen -->
    <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-ink/30 lg:hidden" @click="sidebarOpen = false" />

    <!-- Sidebar (a drawer below lg) -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-40 w-[248px] shrink-0 bg-white border-r border-line px-4 py-6 flex flex-col transition-all duration-200',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full max-lg:invisible',
        'lg:sticky lg:top-0 lg:h-screen lg:translate-x-0',
      ]"
    >
      <div class="relative flex items-center justify-center min-h-11">
        <Link :href="route('superadmin.dashboard')" class="flex w-full justify-center px-10 lg:px-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200" aria-label="SELERA">
          <img :src="asset('/images/selera-logo.svg')" alt="SELERA" class="w-3/4 h-auto" />
        </Link>
        <button type="button" class="lg:hidden absolute -right-2 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center rounded-xl text-ink-muted hover:bg-surface" aria-label="Tutup menu" @click="sidebarOpen = false">
          <XMarkIcon class="w-5 h-5" />
        </button>
      </div>

      <nav class="flex-1 mt-8 space-y-1 overflow-y-auto">
        <Link
          v-for="item in menu"
          :key="item.route"
          :href="route(item.route)"
          :aria-current="item.active ? 'page' : undefined"
          :class="[
            'h-11 flex items-center gap-3 px-3 rounded-xl font-display text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200',
            item.active ? 'bg-selera-50 text-selera-600 font-bold' : 'text-ink font-semibold hover:bg-surface',
          ]"
        >
          <component :is="item.icon" :class="['w-5 h-5 shrink-0', !item.active && 'text-ink-muted']" />
          {{ item.label }}
        </Link>
      </nav>

      <p class="border-t border-line pt-4 px-3 text-xs text-ink-muted truncate">Versi {{ page.props.appVersion }}</p>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
      <!-- Topbar -->
      <header class="sticky top-0 z-20 bg-white border-b border-line px-4 lg:px-8 py-4 flex items-center gap-3">
        <button type="button" class="lg:hidden w-11 h-11 shrink-0 -ml-2 flex items-center justify-center rounded-xl text-ink hover:bg-surface" aria-label="Buka menu" @click="sidebarOpen = true">
          <Bars3Icon class="w-6 h-6" />
        </button>

        <nav aria-label="Breadcrumb" class="min-w-0 flex-1 text-[13px] text-ink-muted truncate">
          <template v-for="(crumb, index) in breadcrumbs" :key="index">
            <span v-if="index > 0" class="mx-1.5" aria-hidden="true">/</span>
            <Link v-if="crumb.href" :href="crumb.href" class="hover:text-selera-600">{{ crumb.label }}</Link>
            <span v-else aria-current="page">{{ crumb.label }}</span>
          </template>
        </nav>

        <form role="search" class="w-full max-w-[380px] min-w-0" @submit.prevent="search">
          <label for="topbar-search" class="sr-only">Cari restoran</label>
          <div class="relative">
            <MagnifyingGlassIcon class="w-5 h-5 text-ink-muted absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              id="topbar-search"
              v-model="query"
              type="search"
              placeholder="Cari restoran"
              class="w-full h-11 pl-10 pr-3 text-sm rounded-xl bg-surface focus:outline-none focus:ring-2 focus:ring-selera-200"
            />
          </div>
        </form>

        <div class="flex items-center gap-3 shrink-0">
          <button
            type="button"
            class="h-11 min-w-11 flex items-center justify-center gap-1.5 rounded-xl px-3 font-display text-sm font-bold text-ink hover:bg-selera-50 hover:text-selera-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200"
            aria-label="Keluar"
            @click="confirmingLogout = true"
          >
            <ArrowLeftEndOnRectangleIcon class="w-5 h-5" />
            <span class="hidden sm:inline">Keluar</span>
          </button>
        </div>
      </header>

      <main class="flex-1">
        <div class="w-full p-4 sm:p-8 flex flex-col gap-6">
          <slot />
        </div>
      </main>
    </div>

    <ConfirmDialog :open="confirmingLogout" title="Keluar dari akun?" confirm-label="Ya, keluar" @cancel="confirmingLogout = false" @confirm="logout">
      Kamu akan keluar dari panel super admin.
    </ConfirmDialog>

    <!-- Flash messages -->
    <div class="fixed top-4 right-4 z-50 space-y-2 w-full max-w-sm pointer-events-none" aria-live="polite">
      <div
        v-for="toast in toasts"
        :key="toast.id"
        :class="[
          'pointer-events-auto flex items-start gap-3 rounded-xl border bg-white px-4 py-3 shadow-lg text-sm',
          toast.type === 'success' ? 'border-ok-bg' : 'border-selera-200',
        ]"
      >
        <CheckCircleIcon v-if="toast.type === 'success'" class="w-5 h-5 text-ok shrink-0" />
        <ExclamationCircleIcon v-else class="w-5 h-5 text-bad shrink-0" />
        <p class="flex-1">{{ toast.message }}</p>
        <button type="button" class="text-gray-400 hover:text-gray-600" aria-label="Tutup" @click="dismiss(toast.id)">
          <XMarkIcon class="w-4 h-4" />
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import '@fontsource-variable/inter'
import { asset } from '@/utils/asset'
import ConfirmDialog from '@/Components/SuperAdmin/ConfirmDialog.vue'
import {
  ArrowLeftEndOnRectangleIcon,
  Bars3Icon,
  BuildingStorefrontIcon,
  CheckCircleIcon,
  ExclamationCircleIcon,
  MagnifyingGlassIcon,
  Squares2X2Icon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'

defineProps({
  title: { type: String, required: true },
  /** [{ label, href? }]; the last one is the current page. */
  breadcrumbs: { type: Array, default: () => [] },
})

const page = usePage()
const user = computed(() => page.props.auth?.user)
const sidebarOpen = ref(false)
const confirmingLogout = ref(false)

// Read from the Inertia page: route().current() keeps the URL of the first full load.
const pathOf = (url) => new URL(url, window.location.origin).pathname.replace(/\/+$/, '')

const menu = computed(() => {
  const current = pathOf(page.url)
  const dashboard = pathOf(route('superadmin.dashboard'))
  const restaurants = pathOf(route('superadmin.restaurants.index'))

  return [
    { label: 'Dashboard', route: 'superadmin.dashboard', icon: Squares2X2Icon, active: current === dashboard },
    { label: 'Site Management', route: 'superadmin.restaurants.index', icon: BuildingStorefrontIcon, active: current === restaurants || current.startsWith(`${restaurants}/`) },
  ]
})

// ── Search: always lands on Site Management ───────────────────────────────────
const query = ref(new URL(page.url, window.location.origin).searchParams.get('q') ?? '')

function search() {
  const q = query.value.trim()
  router.get(route('superadmin.restaurants.index'), q ? { q } : {})
}

// ── Toasts ────────────────────────────────────────────────────────────────────
const toasts = ref([])
let nextId = 0

function dismiss(id) {
  toasts.value = toasts.value.filter((toast) => toast.id !== id)
}

function push(type, message) {
  const id = ++nextId
  toasts.value.push({ id, type, message })
  setTimeout(() => dismiss(id), 5000)
}

// Each visit brings a new flash object, so the same text twice still shows twice.
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) push('success', flash.success)
    if (flash?.error) push('error', flash.error)
  },
  { immediate: true },
)

onUnmounted(router.on('navigate', () => {
  sidebarOpen.value = false
}))

function logout() {
  router.post(route('admin.logout'))
}
</script>
