<template>
  <section :class="['bg-white rounded-2xl shadow-card', flush ? 'overflow-hidden' : 'p-6']">
    <header v-if="title || $slots.action" :class="['flex items-start justify-between gap-4', flush ? 'p-6 pb-4' : 'mb-4']">
      <div class="min-w-0">
        <h2 class="font-display text-xl font-extrabold text-ink">{{ title }}</h2>
        <p v-if="subtitle" class="mt-0.5 text-[13px] text-ink-muted">{{ subtitle }}</p>
      </div>
      <slot name="action" />
    </header>
    <slot />
  </section>
</template>

<script setup>
defineProps({
  title: { type: String, default: '' },
  subtitle: { type: String, default: '' },
  // No body padding, for tables and lists that run to the edge.
  flush: { type: Boolean, default: false },
})
</script>
