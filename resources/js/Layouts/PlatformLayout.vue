<template>
  <div class="min-h-screen flex flex-col bg-surface font-platform text-ink">
    <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-gray-200">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
        <Link :href="route('home')" class="flex items-center">
          <img :src="asset('/images/selera-logo.svg')" alt="SELERA" class="h-7 w-auto" />
        </Link>
        <Link
          :href="dashboardUrl ?? route('admin.login')"
          class="inline-flex items-center h-11 px-5 rounded-full bg-selera-600 hover:bg-selera-700 text-white font-display text-sm font-bold focus:outline-none focus:ring-2 focus:ring-selera-200"
        >
          {{ dashboardUrl ? 'Ke dashboard' : 'Masuk' }}
        </Link>
      </div>
    </header>

    <main class="flex-1">
      <slot />
    </main>

    <footer class="border-t border-gray-200 bg-white">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 text-sm text-gray-500">
        © {{ year }} SELERA
      </div>
    </footer>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { asset } from '@/utils/asset'
import '@fontsource-variable/inter'

defineProps({
  /** Set when logged in: the dashboard of the user's role. */
  dashboardUrl: { type: String, default: null },
})

const year = new Date().getFullYear()
</script>
