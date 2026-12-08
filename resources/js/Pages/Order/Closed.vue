<template>
  <div class="min-h-screen bg-brand-50 flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-lg p-8 text-center">
      <img v-if="branding.logo_url" :src="branding.logo_url" :alt="name" class="h-20 mx-auto mb-3 object-contain" />
      <h1 class="text-2xl font-bold text-gray-800 mb-2">{{ name }}</h1>
      <p class="text-gray-500">{{ message }}</p>
    </div>
  </div>
</template>

<script setup>
import { useBranding } from '@/composables/useBranding'

defineProps({
  name: { type: String, required: true },
  message: { type: String, required: true },
})

const branding = useBranding()
</script>
