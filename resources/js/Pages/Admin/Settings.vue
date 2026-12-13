<template>
  <AdminLayout title="Pengaturan">
    <div v-if="flash.success" class="mb-4 bg-green-50 border border-green-200 text-green-700 text-sm rounded-xl px-4 py-3">
      {{ flash.success }}
    </div>

    <!-- Side by side on wide screens, stacked on small ones. -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-stretch">
      <BrandingForm :settings="brandingSettings" :action="route('admin.branding.update')" />
      <ChatbotSettingsForm :settings="chatbotSettings" />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import BrandingForm from '@/Components/BrandingForm.vue'
import ChatbotSettingsForm from '@/Components/ChatbotSettingsForm.vue'

defineProps({
  brandingSettings: { type: Object, required: true },
  chatbotSettings: { type: Object, required: true },
})

const page = usePage()
const flash = computed(() => page.props.flash ?? {})
</script>
