<template>
  <div class="px-6 py-10 text-center">
    <component :is="icon" class="w-10 h-10 mx-auto text-ink-muted" aria-hidden="true" />
    <p class="mt-3 text-sm text-ink-muted">{{ message }}</p>
    <div v-if="$slots.default" class="mt-4 flex justify-center">
      <slot />
    </div>
  </div>
</template>

<script setup>
defineProps({
  icon: { type: [Object, Function], required: true },
  message: { type: String, required: true },
})
</script>
