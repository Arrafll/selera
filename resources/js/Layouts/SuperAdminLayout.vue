<template>
    <Head :title="title" />
    <div class="min-h-screen bg-gray-100">
        <header class="bg-brand-900 text-white">
            <div class="max-w-5xl mx-auto px-4 py-3 flex items-center gap-4">
                <Link :href="route('superadmin.restaurants.index')" class="font-bold flex-1">
                    Super Admin
                </Link>
                <span class="text-sm text-brand-200 hidden sm:block">{{ user?.name }}</span>
                <button type="button" @click="logout"
                    class="flex items-center gap-1.5 text-sm font-medium px-3 py-1.5 rounded-lg hover:bg-brand-800 transition-colors">
                    <ArrowLeftEndOnRectangleIcon class="w-4 h-4" />
                    Keluar
                </button>
            </div>
        </header>

        <main class="max-w-5xl mx-auto p-6">
            <h1 class="text-lg font-semibold text-gray-800 mb-4">{{ title }}</h1>

            <div v-if="flash.success" class="mb-4 bg-green-50 border border-green-200 text-green-700 text-sm rounded-xl px-4 py-3">
                {{ flash.success }}
            </div>

            <slot />
        </main>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ArrowLeftEndOnRectangleIcon } from '@heroicons/vue/24/outline'

defineProps({
    title: { type: String, required: true },
})

const page = usePage()
const user = computed(() => page.props.auth?.user)
const flash = computed(() => page.props.flash ?? {})

function logout() {
    router.post(route('admin.logout'))
}
</script>
