<template>
  <div class="bg-white p-6">
    <dt class="text-[13px] text-ink-muted">{{ label }}</dt>
    <dd
      :class="[
        'mt-2 font-display tabular-nums leading-none',
        emphasis ? 'text-[40px] font-black text-selera-600' : 'text-[32px] font-extrabold text-ink',
      ]"
    >
      {{ value }}
    </dd>
    <dd v-if="sublabel" :class="['mt-2 text-[13px]', warn ? 'text-warn font-semibold' : 'text-ink-muted']">{{ sublabel }}</dd>
    <dd v-if="delta" :class="['mt-1 text-[13px] font-semibold', deltaClasses[trend]]">{{ delta }}</dd>
  </div>
</template>

<script setup>
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], required: true },
  emphasis: { type: Boolean, default: false },
  sublabel: { type: String, default: '' },
  /** Shows the sublabel as a warning. */
  warn: { type: Boolean, default: false },
  /** e.g. "+8% dari minggu lalu" */
  delta: { type: String, default: '' },
  trend: { type: String, default: 'flat', validator: (v) => ['up', 'down', 'flat'].includes(v) },
})

const deltaClasses = { up: 'text-ok', down: 'text-bad', flat: 'text-ink-muted' }
</script>
