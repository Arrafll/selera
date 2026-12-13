<template>
  <span :class="['inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-lg whitespace-nowrap', variants[variant]]">
    <slot />
  </span>
</template>

<script setup>
defineProps({
  variant: { type: String, default: 'neutral', validator: (v) => ['ok', 'warn', 'bad', 'neutral', 'brand'].includes(v) },
})

const variants = {
  ok: 'bg-ok-bg text-ok',
  warn: 'bg-warn-bg text-warn',
  bad: 'bg-bad-bg text-bad',
  neutral: 'bg-line text-[#4A4A4A]',
  brand: 'bg-selera-50 text-selera-600',
}
</script>
