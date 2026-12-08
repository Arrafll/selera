<template>
    <Head :title="title" />
    <header class="bg-brand-800 text-white shadow-lg">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
                <!-- Logo + subtitle -->
                <div class="flex items-center gap-3 flex-1">
                    <img v-if="branding.logo_url" :src="branding.logo_url" :alt="branding.name"
                        class="h-16 w-16 object-contain rounded-full bg-white p-0.5 flex-shrink-0" />
                    <span v-else-if="branding.name" class="font-bold text-lg flex-shrink-0 border-r border-white/30 pr-3">
                        {{ branding.name }}
                    </span>
                    <div>
                        <h1 class="text-xl font-bold leading-tight">{{ title }}</h1>
                        <p class="text-brand-200 text-sm mt-0.5">{{ subtitle || (branding.logo_url ? branding.name : '') }}</p>
                    </div>
                </div>

                <slot name="actions" />
            </div>
    </header>
</template>

<script setup>
import { Head } from '@inertiajs/vue3'
import { useBranding } from '@/composables/useBranding'

defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
})

const branding = useBranding()
</script>
