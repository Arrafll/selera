<template>
  <Head :title="title" />
  <div class="min-h-screen bg-surface lg:flex">
    <!-- Backdrop when the sidebar is opened on a small screen -->
    <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-gray-900/30 lg:hidden" @click="sidebarOpen = false" />

    <!-- Sidebar -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-40 w-64 shrink-0 bg-white border-r border-gray-200 flex flex-col transition-transform duration-200',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
        'lg:sticky lg:top-0 lg:h-screen lg:translate-x-0',
      ]"
    >
      <div class="h-16 px-5 flex items-center justify-between border-b border-gray-100">
        <Link :href="route('superadmin.dashboard')" class="flex items-baseline gap-2">
          <span class="text-xl font-bold tracking-tight text-selera-600">Selera</span>
          <span class="text-[11px] font-medium uppercase tracking-wider text-gray-400">Super Admin</span>
        </Link>
        <button type="button" class="lg:hidden p-1 text-gray-400 hover:text-gray-600" aria-label="Tutup menu" @click="sidebarOpen = false">
          <XMarkIcon class="w-5 h-5" />
        </button>
      </div>

      <nav class="flex-1 px-3 py-4 space-y-1">
        <Link
          v-for="item in menu"
          :key="item.route"
          :href="route(item.route)"
          :aria-current="item.active ? 'page' : undefined"
          :class="[
            'relative flex items-center gap-3 pl-4 pr-3 py-2 rounded-lg text-sm font-medium transition-colors',
            item.active ? 'bg-selera-50 text-selera-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900',
          ]"
        >
          <span v-if="item.active" class="absolute left-0 inset-y-1.5 w-1 rounded-r bg-selera-500" />
          <component :is="item.icon" class="w-5 h-5 shrink-0" />
          {{ item.label }}
        </Link>
      </nav>

      <div class="border-t border-gray-100 p-4">
        <p class="text-sm font-medium text-gray-900 truncate">{{ user?.name }}</p>
        <p class="text-xs text-gray-500 truncate">{{ user?.email }}</p>
        <button
          type="button"
          class="mt-3 w-full flex items-center justify-center gap-2 text-sm font-medium px-3 py-2 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50"
          @click="logout"
        >
          <ArrowLeftEndOnRectangleIcon class="w-4 h-4" />
          Keluar
        </button>
      </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
      <!-- Topbar -->
      <header class="sticky top-0 z-20 bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center gap-4">
          <button type="button" class="lg:hidden p-1 -ml-1 text-gray-500 hover:text-gray-700" aria-label="Buka menu" @click="sidebarOpen = true">
            <Bars3Icon class="w-6 h-6" />
          </button>

          <div class="min-w-0 flex-1">
            <nav v-if="breadcrumbs.length" aria-label="Breadcrumb" class="text-xs text-gray-500 truncate">
              <template v-for="(crumb, index) in breadcrumbs" :key="index">
                <span v-if="index > 0" class="mx-1.5 text-gray-300">/</span>
                <Link v-if="crumb.href" :href="crumb.href" class="hover:text-selera-600">{{ crumb.label }}</Link>
                <span v-else class="text-gray-700">{{ crumb.label }}</span>
              </template>
            </nav>
            <h1 class="text-lg font-semibold text-gray-900 truncate">{{ title }}</h1>
          </div>

          <form role="search" class="hidden sm:block w-64 xl:w-80" @submit.prevent="search">
            <label for="topbar-search" class="sr-only">Cari restoran</label>
            <div class="relative">
              <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                id="topbar-search"
                v-model="query"
                type="search"
                placeholder="Cari restoran (nama / slug)"
                class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-200 bg-surface focus:bg-white focus:outline-none focus:ring-2 focus:ring-selera-200 focus:border-selera-300"
              />
            </div>
          </form>
        </div>
      </header>

      <main class="flex-1">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
          <slot />
        </div>
      </main>
    </div>

    <!-- Flash messages -->
    <div class="fixed top-4 right-4 z-50 space-y-2 w-full max-w-sm pointer-events-none" aria-live="polite">
      <div
        v-for="toast in toasts"
        :key="toast.id"
        :class="[
          'pointer-events-auto flex items-start gap-3 rounded-xl border bg-white px-4 py-3 shadow-lg text-sm',
          toast.type === 'success' ? 'border-green-200' : 'border-selera-200',
        ]"
      >
        <CheckCircleIcon v-if="toast.type === 'success'" class="w-5 h-5 text-green-600 shrink-0" />
        <ExclamationCircleIcon v-else class="w-5 h-5 text-selera-600 shrink-0" />
        <p class="flex-1 text-gray-700">{{ toast.message }}</p>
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

const menu = computed(() => [
  { label: 'Dashboard', route: 'superadmin.dashboard', icon: Squares2X2Icon, active: route().current('superadmin.dashboard') },
  { label: 'Site Management', route: 'superadmin.restaurants.index', icon: BuildingStorefrontIcon, active: route().current('superadmin.restaurants.*') },
])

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
