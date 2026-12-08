<template>
  <span :class="['inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full border', tones[tone]]">
    <slot />
  </span>
</template>

<script setup>
defineProps({
  tone: { type: String, default: 'neutral', validator: (v) => ['success', 'neutral', 'warning'].includes(v) },
})

const tones = {
  success: 'bg-green-50 text-green-700 border-green-200',
  neutral: 'bg-gray-100 text-gray-600 border-gray-200',
  warning: 'bg-yellow-50 text-yellow-800 border-yellow-200',
}
</script>
