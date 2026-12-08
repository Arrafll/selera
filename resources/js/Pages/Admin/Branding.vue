<template>
  <AdminLayout title="Branding">
    <div v-if="flash.success" class="mb-4 bg-green-50 border border-green-200 text-green-700 text-sm rounded-xl px-4 py-3">
      {{ flash.success }}
    </div>

    <BrandingForm :settings="brandingSettings" :action="route('admin.branding.update')" />
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import BrandingForm from '@/Components/BrandingForm.vue'

defineProps({
  brandingSettings: { type: Object, required: true },
})

const page = usePage()
const flash = computed(() => page.props.flash ?? {})
</script>
