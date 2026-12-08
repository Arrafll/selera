<template>
    <AppHeader :title="title" :subtitle="subtitle">
        <template #actions>
            <slot name="header-actions" />
        </template>
    </AppHeader>
    <slot />
</template>

<script setup>
import AppHeader from '@/Components/AppHeader.vue'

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
</script>
