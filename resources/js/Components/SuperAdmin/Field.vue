<template>
  <div>
    <label :for="id" class="block text-sm font-semibold text-ink mb-1">
      {{ label }}
      <span v-if="optional" class="font-normal text-ink-muted">(opsional)</span>
    </label>
    <slot />
    <p v-if="error" class="mt-1 text-xs text-selera-700">{{ error }}</p>
    <p v-else-if="hint" class="mt-1 text-xs text-ink-muted">{{ hint }}</p>
  </div>
</template>

<script setup>
defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  error: { type: String, default: '' },
  hint: { type: String, default: '' },
  optional: { type: Boolean, default: false },
})
</script>
