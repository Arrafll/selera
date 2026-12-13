<template>
  <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center gap-4 min-w-0">
      <slot name="leading" />
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
          <h1 class="font-display text-[32px] leading-[38px] font-extrabold text-ink break-words">{{ title }}</h1>
          <slot name="badge" />
        </div>
        <div v-if="subtitle || $slots.subtitle" class="mt-1 text-[15px] text-ink-muted">
          <slot name="subtitle">{{ subtitle }}</slot>
        </div>
      </div>
    </div>
    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-3 shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
})
</script>
