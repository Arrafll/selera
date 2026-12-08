<template>
  <SuperAdminLayout title="Dashboard" :breadcrumbs="[{ label: 'Dashboard' }]">
    <!-- Aggregates only: no customer data is shown anywhere in this panel. -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
      <div v-for="card in cards" :key="card.label" class="bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between">
          <p class="text-sm text-gray-500">{{ card.label }}</p>
          <div :class="['w-9 h-9 rounded-lg flex items-center justify-center', card.iconClass]">
            <component :is="card.icon" class="w-5 h-5" />
          </div>
        </div>
        <p class="mt-3 text-3xl font-semibold text-gray-900 tabular-nums">{{ formatNumber(card.value) }}</p>
      </div>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="lg:col-span-2 space-y-6">
        <Card title="Perlu perhatian" :description="`Restoran aktif tanpa menu, tanpa meja, atau tanpa order ${idleDays} hari terakhir.`" flush>
          <template #actions>
            <Badge v-if="attention.total" tone="warning">{{ attention.total }}</Badge>
          </template>

          <ul v-if="attention.items.length" class="divide-y divide-gray-100">
            <li v-for="item in attention.items" :key="item.id" class="px-5 py-3 flex items-center gap-4">
              <div class="min-w-0 flex-1">
                <p class="text-sm font-medium text-gray-900 truncate">{{ item.name }}</p>
                <div class="mt-1 flex flex-wrap gap-1.5">
                  <Badge v-for="reason in item.reasons" :key="reason" tone="warning">
                    <ExclamationTriangleIcon class="w-3.5 h-3.5" />
                    {{ reason }}
                  </Badge>
                </div>
              </div>
              <Link :href="route('superadmin.restaurants.show', item.id)" class="shrink-0 text-sm font-medium text-selera-600 hover:text-selera-700">
                Lihat detail
              </Link>
            </li>
          </ul>
          <div v-else class="px-5 py-10 text-center">
            <CheckCircleIcon class="w-8 h-8 mx-auto text-green-500" />
            <p class="mt-2 text-sm text-gray-500">Semua restoran aktif dalam kondisi baik.</p>
          </div>
          <p v-if="attention.total > attention.items.length" class="px-5 py-3 border-t border-gray-100 text-xs text-gray-500">
            Dan {{ attention.total - attention.items.length }} restoran lainnya.
          </p>
        </Card>

        <Card title="Restoran terbaru" flush>
          <template #actions>
            <Link :href="route('superadmin.restaurants.index')" class="text-sm font-medium text-selera-600 hover:text-selera-700">Lihat semua</Link>
          </template>

          <ul v-if="latest.length" class="divide-y divide-gray-100">
            <li v-for="item in latest" :key="item.id">
              <Link :href="route('superadmin.restaurants.show', item.id)" class="px-5 py-3 flex items-center gap-4 hover:bg-gray-50">
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ item.name }}</p>
                  <p class="text-xs text-gray-500 font-mono truncate">/r/{{ item.slug }}</p>
                </div>
                <Badge :tone="item.is_active ? 'success' : 'neutral'">{{ item.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                <span class="hidden sm:block w-28 text-right text-xs text-gray-500">{{ formatShortDate(item.created_at) }}</span>
              </Link>
            </li>
          </ul>
          <p v-else class="px-5 py-10 text-center text-sm text-gray-500">Belum ada restoran.</p>
        </Card>
      </div>

      <Card title="Informasi sistem">
        <dl class="space-y-3 text-sm">
          <div v-for="row in systemRows" :key="row.label" class="flex justify-between gap-4">
            <dt class="text-gray-500">{{ row.label }}</dt>
            <dd :class="['text-gray-900 font-medium text-right', row.mono && 'font-mono']">{{ row.value }}</dd>
          </div>
        </dl>
      </Card>
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import {
  BuildingStorefrontIcon,
  CheckCircleIcon,
  ClockIcon,
  ExclamationTriangleIcon,
  NoSymbolIcon,
  ShoppingBagIcon,
} from '@heroicons/vue/24/outline'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import Card from '@/Components/SuperAdmin/Card.vue'
import Badge from '@/Components/SuperAdmin/Badge.vue'
import { useFormat } from '@/composables/useFormat'

const props = defineProps({
  stats: { type: Object, required: true },
  idleDays: { type: Number, required: true },
  attention: { type: Object, required: true },
  latest: { type: Array, required: true },
  system: { type: Object, required: true },
})

const { formatShortDate } = useFormat()
const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(value)

const cards = computed(() => [
  { label: 'Restoran aktif', value: props.stats.active, icon: BuildingStorefrontIcon, iconClass: 'bg-green-50 text-green-600' },
  { label: 'Restoran nonaktif', value: props.stats.inactive, icon: NoSymbolIcon, iconClass: 'bg-gray-100 text-gray-500' },
  { label: 'Order hari ini', value: props.stats.ordersToday, icon: ShoppingBagIcon, iconClass: 'bg-selera-50 text-selera-600' },
  { label: `Tanpa order ${props.idleDays} hari`, value: props.stats.idle, icon: ClockIcon, iconClass: 'bg-yellow-50 text-yellow-700' },
])

const systemRows = computed(() => [
  { label: 'Environment', value: props.system.environment, mono: true },
  { label: 'Akun owner', value: formatNumber(props.system.owners) },
])
</script>
