<template>
  <footer class="text-center py-6 text-brand-700 text-sm border-t border-brand-200">
    © {{ year }} {{ brand || branding.name || 'Selera' }} — {{ tagline }}
  </footer>
</template>

<script setup>
import { useBranding } from '@/composables/useBranding'

defineProps({
  brand: {
    type: String,
    default: '',
  },
  tagline: {
    type: String,
    default: 'Made by Team 7',
  },
})

const year = new Date().getFullYear()
const branding = useBranding()
</script>
