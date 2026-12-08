<template>
  <SuperAdminLayout title="Site Management" :breadcrumbs="[{ label: 'Site Management' }]">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
      <div>
        <h2 class="text-base font-semibold text-gray-900">Restoran</h2>
        <p class="text-sm text-gray-500">Kelola restoran yang terdaftar di Selera.</p>
      </div>
      <Link :href="route('superadmin.restaurants.create')" class="inline-flex items-center gap-2 bg-selera-600 hover:bg-selera-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">
        <PlusIcon class="w-4 h-4" />
        Tambah restoran
      </Link>
    </div>

    <div class="bg-white rounded-xl border border-gray-200">
      <div class="px-5 pt-4 flex flex-wrap items-end justify-between gap-4 border-b border-gray-100">
        <nav class="flex gap-6 -mb-px" aria-label="Filter status">
          <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="route('superadmin.restaurants.index', queryFor({ status: tab.key }))"
            preserve-scroll
            :aria-current="filters.status === tab.key ? 'page' : undefined"
            :class="[
              'pb-3 text-sm font-medium border-b-2 flex items-center gap-2',
              filters.status === tab.key ? 'border-selera-500 text-selera-600' : 'border-transparent text-gray-500 hover:text-gray-700',
            ]"
          >
            {{ tab.label }}
            <span :class="['text-xs px-1.5 py-0.5 rounded-full tabular-nums', filters.status === tab.key ? 'bg-selera-50 text-selera-600' : 'bg-gray-100 text-gray-500']">
              {{ counts[tab.key] }}
            </span>
          </Link>
        </nav>

        <form role="search" class="pb-3 w-full sm:w-72" @submit.prevent="search">
          <label for="restaurant-search" class="sr-only">Cari restoran</label>
          <div class="relative">
            <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              id="restaurant-search"
              v-model="q"
              type="search"
              placeholder="Cari nama atau slug"
              class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-selera-200 focus:border-selera-300"
            />
          </div>
        </form>
      </div>

      <div v-if="restaurants.data.length" class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              <th class="px-5 py-3">Restoran</th>
              <th class="px-5 py-3">Status</th>
              <th class="px-5 py-3">Order terakhir</th>
              <th class="px-5 py-3 text-right">Menu</th>
              <th class="px-5 py-3 text-right">Meja</th>
              <th class="px-5 py-3">Dibuat</th>
              <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 border-t border-gray-100">
            <tr v-for="restaurant in restaurants.data" :key="restaurant.id" class="hover:bg-gray-50">
              <td class="px-5 py-3">
                <p class="font-medium text-gray-900">{{ restaurant.name }}</p>
                <a :href="restaurant.public_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-mono text-gray-500 hover:text-selera-600">
                  /r/{{ restaurant.slug }}
                  <ArrowTopRightOnSquareIcon class="w-3 h-3" />
                </a>
              </td>
              <td class="px-5 py-3">
                <Badge :tone="restaurant.is_active ? 'success' : 'neutral'">{{ restaurant.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
              </td>
              <td class="px-5 py-3 text-gray-600 whitespace-nowrap" :title="restaurant.last_order_at ? formatDate(restaurant.last_order_at) : undefined">
                {{ formatRelative(restaurant.last_order_at, 'Belum ada') }}
              </td>
              <td class="px-5 py-3 text-right tabular-nums text-gray-600">{{ restaurant.menus_count }}</td>
              <td class="px-5 py-3 text-right tabular-nums text-gray-600">{{ restaurant.tables_count }}</td>
              <td class="px-5 py-3 text-gray-600 whitespace-nowrap">{{ formatShortDate(restaurant.created_at) }}</td>
              <td class="px-5 py-3 text-right">
                <Link :href="route('superadmin.restaurants.show', restaurant.id)" class="inline-block px-3 py-1.5 text-sm font-medium rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50">
                  Kelola
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="px-5 py-16 text-center">
        <BuildingStorefrontIcon class="w-10 h-10 mx-auto text-gray-300" />
        <p class="mt-3 text-sm font-medium text-gray-900">
          {{ filters.q ? `Tidak ada restoran yang cocok dengan "${filters.q}".` : 'Belum ada restoran di sini.' }}
        </p>
        <p class="mt-1 text-sm text-gray-500">Tambahkan restoran baru beserta akun owner-nya.</p>
        <Link :href="route('superadmin.restaurants.create')" class="mt-4 inline-flex items-center gap-2 bg-selera-600 hover:bg-selera-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">
          <PlusIcon class="w-4 h-4" />
          Tambah restoran
        </Link>
      </div>

      <div v-if="restaurants.last_page > 1" class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-sm">
        <p class="text-gray-500">
          {{ restaurants.from }}–{{ restaurants.to }} dari {{ restaurants.total }} restoran
        </p>
        <div class="flex gap-2">
          <Link v-if="restaurants.prev_page_url" :href="restaurants.prev_page_url" preserve-scroll class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50">Sebelumnya</Link>
          <Link v-if="restaurants.next_page_url" :href="restaurants.next_page_url" preserve-scroll class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50">Berikutnya</Link>
        </div>
      </div>
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import {
  ArrowTopRightOnSquareIcon,
  BuildingStorefrontIcon,
  MagnifyingGlassIcon,
  PlusIcon,
} from '@heroicons/vue/24/outline'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import Badge from '@/Components/SuperAdmin/Badge.vue'
import { useFormat } from '@/composables/useFormat'

const props = defineProps({
  restaurants: { type: Object, required: true },
  filters: { type: Object, required: true },
  counts: { type: Object, required: true },
})

const { formatDate, formatRelative, formatShortDate } = useFormat()

const tabs = [
  { key: 'all', label: 'Semua' },
  { key: 'active', label: 'Aktif' },
  { key: 'inactive', label: 'Nonaktif' },
]

const q = ref(props.filters.q)

/** Current filters with some replaced; defaults are left out of the URL. */
function queryFor(changes) {
  const query = { q: props.filters.q, status: props.filters.status, ...changes }

  return Object.fromEntries(Object.entries(query).filter(([key, value]) => value && !(key === 'status' && value === 'all')))
}

function search() {
  router.get(route('superadmin.restaurants.index'), queryFor({ q: q.value.trim() }), { preserveState: true, preserveScroll: true })
}
</script>
