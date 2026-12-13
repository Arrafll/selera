<template>
  <div role="group" :aria-label="label" class="inline-flex flex-wrap gap-1 rounded-full border border-line bg-white p-1">
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      :aria-pressed="modelValue === option.value"
      :class="[
        'h-11 px-4 rounded-full font-display text-sm font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200',
        modelValue === option.value ? 'bg-ink text-white' : 'text-ink hover:bg-surface',
      ]"
      @click="$emit('update:modelValue', option.value)"
    >
      {{ option.label }}
    </button>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: [String, Number], required: true },
  /** [{ value, label }] */
  options: { type: Array, required: true },
  label: { type: String, default: 'Pilih periode' },
})

defineEmits(['update:modelValue'])
</script>
