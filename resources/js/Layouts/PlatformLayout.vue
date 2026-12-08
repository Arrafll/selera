<template>
  <div class="min-h-screen flex flex-col bg-surface text-gray-900">
    <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-gray-200">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
        <Link :href="route('home')" class="text-xl font-bold tracking-tight text-selera-600">Selera</Link>
        <Link
          :href="dashboardUrl ?? route('admin.login')"
          class="inline-flex items-center px-4 py-2 rounded-lg bg-selera-600 hover:bg-selera-700 text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-selera-200"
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
        © {{ year }} Selera
      </div>
    </footer>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

defineProps({
  /** Set when logged in: the dashboard of the user's role. */
  dashboardUrl: { type: String, default: null },
})

const year = new Date().getFullYear()
</script>
