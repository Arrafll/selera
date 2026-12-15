<template>
  <button
    type="button"
    :class="[
      'inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors',
      'focus:outline-none focus-visible:ring-2 disabled:opacity-50 disabled:cursor-not-allowed',
      variants[variant],
    ]"
  >
    <component :is="icon" v-if="icon" class="w-4 h-4 shrink-0" aria-hidden="true" />
    <slot />
  </button>
</template>

<script setup>
// Soft, neutral action button for table rows.
//   neutral — default (Edit, Detail)
//   primary — soft brand tint for the main next step (Proses)
//   danger  — neutral at rest, red only on hover/focus (Hapus)
defineProps({
  icon: { type: [Object, Function], default: null },
  variant: { type: String, default: 'neutral', validator: (v) => ['neutral', 'primary', 'danger'].includes(v) },
})

const variants = {
  neutral: 'bg-gray-50 border-gray-200 text-gray-600 hover:bg-gray-100 hover:text-gray-800 focus-visible:ring-gray-300',
  primary: 'bg-brand-50 border-brand-100 text-brand-700 hover:bg-brand-100 focus-visible:ring-brand-300',
  danger: 'bg-white border-gray-200 text-gray-500 hover:bg-red-50 hover:border-red-200 hover:text-red-600 focus-visible:ring-red-200',
}
</script>
