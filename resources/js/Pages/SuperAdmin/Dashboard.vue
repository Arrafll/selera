<template>
  <SuperAdminLayout title="Dashboard" :breadcrumbs="[{ label: 'Dashboard' }]">
    <!-- Counts only: no money and no customer data is shown anywhere in this panel. -->
    <PageHeader title="Dashboard" :subtitle="`Data diperbarui ${updatedAt} WIB.`">
      <template #actions>
        <SegmentedControl :model-value="period" :options="periodOptions" @update:model-value="changePeriod" />
      </template>
    </PageHeader>

    <StatGroup>
      <StatItem v-for="stat in stats" :key="stat.label" v-bind="stat" />
    </StatGroup>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <Panel title="Onboarding restoran" :subtitle="funnelSubtitle">
        <ul class="space-y-3">
          <li v-for="(stage, index) in stages" :key="stage.label" class="flex items-center gap-3 text-sm">
            <span class="w-24 sm:w-28 shrink-0">{{ stage.label }}</span>
            <div class="flex-1 h-3 rounded-full bg-surface overflow-hidden" aria-hidden="true">
              <div :class="['h-full rounded-full', barColors[index]]" :style="{ width: `${stage.percent}%` }" />
            </div>
            <span class="w-16 shrink-0 text-right tabular-nums">
              <span class="font-display font-extrabold">{{ stage.count }}</span>
              <span v-if="stage.drop > 0" class="ml-1.5 text-xs text-bad" :aria-label="`${stage.drop} lebih sedikit dari tahap sebelumnya`">−{{ stage.drop }}</span>
            </span>
          </li>
        </ul>
        <p v-if="dropSentence" class="mt-4 text-[13px] text-ink-muted">{{ dropSentence }}</p>
      </Panel>

      <Panel title="Perlu perhatian" flush>
        <template #action>
          <span v-if="attention.count" class="inline-flex min-w-7 justify-center rounded-lg bg-selera-600 px-2 py-1 text-xs font-bold text-white">{{ attention.count }}</span>
        </template>

        <ul v-if="attention.items.length" class="divide-y divide-line border-t border-line">
          <li v-for="item in attention.items" :key="`${item.type}-${item.id}`" class="px-6 py-3 flex items-center gap-4">
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <Badge :variant="attentionVariants[item.type]">{{ item.label }}</Badge>
                <p class="text-sm font-semibold truncate">{{ item.name }}</p>
              </div>
              <p class="mt-1 text-[13px] text-ink-muted">{{ item.detail }}</p>
            </div>
            <Button variant="ghost" class="shrink-0" :href="route('superadmin.restaurants.show', item.id)" :aria-label="`Lihat ${item.name}`">Lihat</Button>
          </li>
        </ul>
        <EmptyState v-else :icon="CheckCircleIcon" message="Semua restoran aktif berjalan normal." />
        <p v-if="attention.count > attention.items.length" class="px-6 py-3 border-t border-line text-xs text-ink-muted">
          Dan {{ attention.count - attention.items.length }} lainnya.
        </p>
      </Panel>
    </div>

    <Panel title="Aktivitas restoran" flush>
      <DataTable v-if="activity.length">
        <thead>
          <tr>
            <th>Restoran</th>
            <th>Status</th>
            <th class="text-right">Order {{ period }} hari</th>
            <th>vs periode lalu</th>
            <th>Per hari</th>
            <th>Order terakhir</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in activity" :key="row.id" class="hover:bg-surface">
            <td>
              <Link :href="route('superadmin.restaurants.show', row.id)" class="font-semibold hover:text-selera-600">{{ row.name }}</Link>
              <p class="text-xs text-ink-muted">/r/{{ row.slug }}</p>
            </td>
            <td><Badge :variant="row.status === 'Aktif' ? 'ok' : 'warn'">{{ row.status }}</Badge></td>
            <td class="text-right font-bold tabular-nums">{{ row.orders }}</td>
            <td :class="['font-semibold whitespace-nowrap', trendClasses[trendOf(row.orders, row.orders_prev)]]">
              {{ changeText(row.change_pct, row.orders) }}
            </td>
            <td>
              <div class="flex h-7 items-end gap-0.5" aria-hidden="true">
                <span
                  v-for="(count, day) in row.daily"
                  :key="day"
                  :class="['w-1.5 rounded-sm', day === row.daily.length - 1 ? 'bg-selera-600' : 'bg-selera-200']"
                  :style="{ height: barHeight(count, row.daily) }"
                />
              </div>
            </td>
            <td class="text-ink-muted whitespace-nowrap">{{ formatRelative(row.last_order_at, 'Belum ada') }}</td>
          </tr>
        </tbody>
      </DataTable>
      <EmptyState v-else :icon="ShoppingBagIcon" message="Belum ada order dari restoran mana pun." />
    </Panel>

  </SuperAdminLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { CheckCircleIcon, ShoppingBagIcon } from '@heroicons/vue/24/outline'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import PageHeader from '@/Components/SuperAdmin/PageHeader.vue'
import Panel from '@/Components/SuperAdmin/Panel.vue'
import StatGroup from '@/Components/SuperAdmin/StatGroup.vue'
import StatItem from '@/Components/SuperAdmin/StatItem.vue'
import SegmentedControl from '@/Components/SuperAdmin/SegmentedControl.vue'
import DataTable from '@/Components/SuperAdmin/DataTable.vue'
import EmptyState from '@/Components/SuperAdmin/EmptyState.vue'
import Badge from '@/Components/SuperAdmin/Badge.vue'
import Button from '@/Components/SuperAdmin/Button.vue'
import { useFormat } from '@/composables/useFormat'

const props = defineProps({
  period: { type: Number, required: true },
  updatedAt: { type: String, required: true },
  status: { type: Object, required: true },
  funnel: { type: Object, required: true },
  attention: { type: Object, required: true },
  activity: { type: Array, required: true },
})

const { formatRelative } = useFormat()
const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(value)

const periodOptions = [
  { value: 7, label: '7 hari' },
  { value: 30, label: '30 hari' },
]

function changePeriod(period) {
  router.get(route('superadmin.dashboard'), { period }, { preserveScroll: true })
}

// ── Comparisons ───────────────────────────────────────────────────────────────
const trendOf = (current, previous) => (current > previous ? 'up' : current < previous ? 'down' : 'flat')
const trendClasses = { up: 'text-ok', down: 'text-bad', flat: 'text-ink-muted' }
const signed = (value) => (value > 0 ? `+${value}` : value < 0 ? `−${Math.abs(value)}` : '0')

/** A null percentage means the previous period had no orders. */
function changeText(pct, current) {
  if (pct === null) return current > 0 ? 'Baru' : '–'

  return `${signed(pct)}%`
}

const stats = computed(() => {
  const s = props.status

  return [
    {
      label: 'Restoran dipakai',
      value: `${formatNumber(s.used)} dari ${formatNumber(s.active)} aktif`,
      emphasis: true,
      delta: `${signed(s.used - s.used_prev)} dari periode lalu`,
      trend: trendOf(s.used, s.used_prev),
      sublabel: `Ada minimal 1 order dalam ${props.period} hari`,
    },
    {
      label: 'Total restoran',
      value: formatNumber(s.restaurants),
      sublabel: `${s.active} aktif · ${s.inactive} nonaktif`,
    },
    {
      label: 'Dalam persiapan',
      value: formatNumber(s.in_setup),
      sublabel: s.stuck ? `${s.stuck} macet lebih dari 3 hari` : '',
      warn: true,
    },
    {
      label: `Order ${props.period} hari`,
      value: formatNumber(s.orders),
      delta: s.orders_change_pct === null
        ? (s.orders > 0 ? 'Baru' : '')
        : `${signed(s.orders_change_pct)}% dari periode lalu`,
      trend: trendOf(s.orders, s.orders_prev),
    },
  ]
})

// ── Onboarding funnel ─────────────────────────────────────────────────────────
const barColors = ['bg-selera-600', 'bg-selera-600', 'bg-selera-500', 'bg-selera-400', 'bg-selera-300']

const stages = computed(() => {
  const all = props.funnel.stages
  const base = all[0].count

  return all.map((stage, index) => ({
    ...stage,
    percent: base ? Math.round((stage.count / base) * 100) : 0,
    drop: index ? all[index - 1].count - stage.count : 0,
  }))
})

const funnelSubtitle = computed(() => {
  const median = props.funnel.median_days_to_first_order
  const base = 'Dari dibuat sampai order pertama.'

  return median === null ? base : `${base} Median ${formatNumber(median)} hari.`
})

const dropSentence = computed(() => {
  const worst = stages.value
    .map((stage, index) => ({ drop: stage.drop, text: index ? `${stages.value[index - 1].label} ke ${stage.label} (−${stage.drop})` : '' }))
    .filter((step) => step.drop > 0)
    .sort((a, b) => b.drop - a.drop)
    .slice(0, 2)

  return worst.length ? `Penurunan terbesar: ${worst.map((step) => step.text).join(' dan ')}.` : ''
})

// ── Attention and activity ────────────────────────────────────────────
const attentionVariants = { stuck: 'warn', drop: 'bad', inactive: 'neutral' }

/** Relative to the busiest of the seven days; an empty day keeps a sliver. */
const barHeight = (count, daily) => (count ? `${Math.max(12, (count / Math.max(...daily)) * 100)}%` : '2px')
</script>
