<template>
  <div class="overflow-x-auto">
    <table class="w-full min-w-[760px] table-fixed text-left text-sm">
      <thead class="bg-[#FAFAFA]">
        <tr class="h-11 border-b border-line">
          <th
            v-for="column in columns"
            :key="column.label"
            scope="col"
            :class="['px-4 first:pl-5 last:pr-5 text-xs font-semibold text-ink-muted', column.width, column.right && 'text-right']"
            :aria-sort="column.key ? ariaSort(column.key) : undefined"
          >
            <button
              v-if="column.key"
              type="button"
              :class="['inline-flex h-11 items-center gap-1 rounded font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200', sort === column.key && 'text-ink']"
              @click="$emit('sort', column.key)"
            >
              {{ column.label }}
              <span aria-hidden="true">{{ sort !== column.key ? '↕' : dir === 'asc' ? '↑' : '↓' }}</span>
            </button>
            <span v-else :class="column.hidden && 'sr-only'">{{ column.label }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="restaurant in restaurants" :key="restaurant.id" class="h-16 border-b border-line hover:bg-surface">
          <td class="pl-5 pr-4">
            <Link
              :href="route('superadmin.restaurants.show', restaurant.id)"
              :class="['block truncate font-bold hover:text-selera-600', !restaurant.is_active && 'text-ink-muted']"
            >
              {{ restaurant.name }}
            </Link>
            <a :href="restaurant.public_url" target="_blank" rel="noopener" class="inline-flex max-w-full items-center gap-1 text-xs text-ink-muted hover:text-selera-600">
              <span class="truncate">/r/{{ restaurant.slug }}</span>
              <ArrowTopRightOnSquareIcon class="w-3 h-3 shrink-0" />
            </a>
          </td>
          <td class="px-4">
            <Badge :variant="restaurant.is_active ? 'ok' : 'neutral'">{{ restaurant.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
          </td>
          <td :class="['px-4 text-right tabular-nums', !restaurant.menus_count && 'text-ink-muted']">{{ restaurant.menus_count }}</td>
          <td :class="['px-4 text-right tabular-nums', !restaurant.tables_count && 'text-ink-muted']">{{ restaurant.tables_count }}</td>
          <td class="px-4 whitespace-nowrap">{{ formatShortDate(restaurant.created_at) }}</td>
          <td class="pl-4 pr-5 text-right">
            <Button variant="secondary" :href="route('superadmin.restaurants.show', restaurant.id)" :aria-label="`Kelola ${restaurant.name}`">
              <Cog6ToothIcon class="w-4 h-4 shrink-0" />
              Kelola
            </Button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ArrowTopRightOnSquareIcon, Cog6ToothIcon } from '@heroicons/vue/24/outline'
import Badge from '@/Components/SuperAdmin/Badge.vue'
import Button from '@/Components/SuperAdmin/Button.vue'
import { useFormat } from '@/composables/useFormat'

const props = defineProps({
  restaurants: { type: Array, required: true },
  sort: { type: String, required: true },
  dir: { type: String, required: true },
})

defineEmits(['sort'])

const { formatShortDate } = useFormat()

const columns = [
  { label: 'Restoran', key: 'name', width: 'w-[38%]' },
  { label: 'Status', width: 'w-[12%]' },
  { label: 'Menu', key: 'menus', width: 'w-[11%]', right: true },
  { label: 'Meja', key: 'tables', width: 'w-[11%]', right: true },
  { label: 'Dibuat', key: 'created_at', width: 'w-[15%]' },
  { label: 'Aksi', width: 'w-[13%]', hidden: true },
]

const ariaSort = (key) => (props.sort !== key ? 'none' : props.dir === 'asc' ? 'ascending' : 'descending')
</script>
