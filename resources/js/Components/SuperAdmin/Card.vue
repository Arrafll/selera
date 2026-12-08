<template>
  <section class="bg-white rounded-xl border border-gray-200">
    <header v-if="title || $slots.actions" class="flex items-center justify-between gap-4 px-5 py-4 border-b border-gray-100">
      <div>
        <h2 class="text-sm font-semibold text-gray-900">{{ title }}</h2>
        <p v-if="description" class="text-xs text-gray-500 mt-0.5">{{ description }}</p>
      </div>
      <slot name="actions" />
    </header>
    <div :class="flush ? '' : 'p-5'">
      <slot />
    </div>
  </section>
</template>

<script setup>
defineProps({
  title: { type: String, default: '' },
  description: { type: String, default: '' },
  // No padding, for tables and lists that run to the edge.
  flush: { type: Boolean, default: false },
})
</script>
