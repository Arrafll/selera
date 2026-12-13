<template>
  <SuperAdminLayout title="Site Management" :breadcrumbs="[{ label: 'Site Management' }]">
    <PageHeader title="Site Management" subtitle="Kelola restoran yang terdaftar di SELERA.">
      <template #actions>
        <Button :href="route('superadmin.restaurants.create')">
          <PlusIcon class="w-5 h-5" />
          Tambah restoran
        </Button>
      </template>
    </PageHeader>

    <!-- overflow-visible: the filter popover must not be clipped. -->
    <Panel flush class="!overflow-visible">
      <div class="flex items-center gap-3 px-5 py-4">
        <form role="search" class="relative flex-1 min-w-0 sm:min-w-[280px]" @submit.prevent="searchNow">
          <label for="restaurant-search" class="sr-only">Cari restoran</label>
          <MagnifyingGlassIcon class="w-4 h-4 text-ink-muted absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            id="restaurant-search"
            v-model="q"
            type="search"
            placeholder="Cari nama atau slug restoran"
            class="w-full h-11 pl-9 pr-3 text-sm rounded-xl border border-line focus:outline-none focus:ring-2 focus:ring-selera-200"
            @input="scheduleSearch"
          />
        </form>
        <FilterPopover :filters="filters" :active-count="filters.status === 'all' ? 0 : 1" @apply="visit" />
      </div>

      <div v-if="chips.length" class="flex flex-wrap items-center gap-2 px-5 pb-4">
        <span v-for="chip in chips" :key="chip.key" class="inline-flex max-w-full items-center gap-1 rounded-full bg-selera-50 py-1 pl-3 pr-1 text-xs font-semibold text-selera-700">
          <span class="truncate">{{ chip.label }}</span>
          <button type="button" class="flex w-6 h-6 shrink-0 items-center justify-center rounded-full hover:bg-selera-100" :aria-label="`Hapus filter ${chip.label}`" @click="chip.remove">
            <XMarkIcon class="w-3.5 h-3.5" />
          </button>
        </span>
        <Button variant="ghost" @click="clearAll">Hapus semua</Button>
        <p class="ml-auto text-[13px] text-ink-muted">{{ total_filtered }} dari {{ total_all }} restoran</p>
      </div>

      <EmptyState v-if="!total_all" :icon="BuildingStorefrontIcon" message="Belum ada restoran">
        <Button :href="route('superadmin.restaurants.create')">
          <PlusIcon class="w-5 h-5" />
          Tambah restoran
        </Button>
      </EmptyState>
      <EmptyState v-else-if="!total_filtered" :icon="MagnifyingGlassIcon" message="Tidak ada restoran yang cocok dengan filter ini">
        <Button variant="secondary" @click="clearAll">Hapus semua filter</Button>
      </EmptyState>

      <template v-else>
        <RestaurantTable :restaurants="restaurants.data" :sort="filters.sort" :dir="filters.dir" @sort="sortBy" />

        <div class="flex items-center justify-between gap-3 px-5 py-3">
          <p class="text-[13px] text-ink-muted">Menampilkan {{ restaurants.from ?? 0 }}–{{ restaurants.to ?? 0 }} dari {{ total_filtered }}</p>
          <div class="flex gap-2">
            <component
              :is="page.url ? Link : 'button'"
              v-for="page in pages"
              :key="page.label"
              :href="page.url || undefined"
              :type="page.url ? undefined : 'button'"
              :disabled="page.url ? undefined : true"
              :preserve-scroll="page.url ? true : undefined"
              :aria-label="page.label"
              class="flex w-10 h-10 items-center justify-center rounded-xl border border-line bg-white disabled:opacity-40 hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200"
            >
              <component :is="page.icon" class="w-5 h-5" />
            </component>
          </div>
        </div>
      </template>
    </Panel>
  </SuperAdminLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import {
  BuildingStorefrontIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
  MagnifyingGlassIcon,
  PlusIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import PageHeader from '@/Components/SuperAdmin/PageHeader.vue'
import Panel from '@/Components/SuperAdmin/Panel.vue'
import EmptyState from '@/Components/SuperAdmin/EmptyState.vue'
import Button from '@/Components/SuperAdmin/Button.vue'
import FilterPopover from './Partials/FilterPopover.vue'
import RestaurantTable from './Partials/RestaurantTable.vue'

const props = defineProps({
  restaurants: { type: Object, required: true },
  filters: { type: Object, required: true },
  total_all: { type: Number, required: true },
  total_filtered: { type: Number, required: true },
})

const q = ref(props.filters.q)
let timer = null
/** The search this page last asked for, to tell it apart from a topbar search. */
let requested = props.filters.q

watch(() => props.filters.q, (value) => {
  if (value !== requested) q.value = requested = value
})

/** Reloads with some filters replaced. No page is sent, so it starts at 1. */
function visit(changes = {}) {
  clearTimeout(timer)
  requested = q.value.trim()

  const defaults = { q: '', status: 'all', sort: 'name', dir: 'asc' }
  const query = { ...props.filters, q: requested, ...changes }

  router.get(
    route('superadmin.restaurants.index'),
    Object.fromEntries(Object.entries(query).filter(([key, value]) => value !== defaults[key])),
    { preserveState: true, preserveScroll: true, replace: true },
  )
}

function scheduleSearch() {
  clearTimeout(timer)
  timer = setTimeout(() => q.value.trim() !== props.filters.q && visit(), 300)
}

function searchNow() {
  visit()
}

function sortBy(key) {
  const current = props.filters.sort === key

  visit({ sort: key, dir: current ? (props.filters.dir === 'asc' ? 'desc' : 'asc') : key === 'created_at' ? 'desc' : 'asc' })
}

function clearSearch() {
  q.value = ''
  visit()
}

function clearAll() {
  q.value = ''
  visit({ status: 'all' })
}

const chips = computed(() => [
  props.filters.status !== 'all' && {
    key: 'status',
    label: `Status: ${props.filters.status === 'active' ? 'Aktif' : 'Nonaktif'}`,
    remove: () => visit({ status: 'all' }),
  },
  props.filters.q && { key: 'q', label: `Cari: ${props.filters.q}`, remove: clearSearch },
].filter(Boolean))

const pages = computed(() => [
  { label: 'Halaman sebelumnya', url: props.restaurants.prev_page_url, icon: ChevronLeftIcon },
  { label: 'Halaman berikutnya', url: props.restaurants.next_page_url, icon: ChevronRightIcon },
])

onBeforeUnmount(() => clearTimeout(timer))
</script>
