<template>
  <header class="bg-white border-b border-line">
    <div class="mx-auto max-w-[1320px] px-5 sm:px-8 h-20 flex items-center justify-between gap-4">
      <a
        href="#top"
        class="inline-flex items-center min-h-11 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-600 focus-visible:ring-offset-2"
      >
        <img :src="asset('/images/selera-logo.svg')" alt="Selera" class="h-7 w-auto" />
      </a>

      <!-- Right side: anchor menu, then Masuk and Hubungi kami. -->
      <div class="flex items-center gap-2 sm:gap-3">
        <nav aria-label="Navigasi halaman" class="hidden md:block mr-2 lg:mr-4">
          <ul class="flex items-center gap-1">
            <li v-for="item in menu" :key="item.href">
              <a
                :href="item.href"
                class="inline-flex items-center min-h-11 px-4 rounded-full text-[15px] font-medium text-ink hover:text-selera-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-600"
              >
                {{ item.label }}
              </a>
            </li>
          </ul>
        </nav>

        <Link
          :href="dashboardUrl ?? route('admin.login')"
          class="inline-flex items-center min-h-11 px-5 rounded-full bg-selera-50 hover:bg-selera-100 text-selera-700 font-display text-[15px] font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-600 focus-visible:ring-offset-2"
        >
          {{ dashboardUrl ? 'Ke dashboard' : 'Masuk' }}
        </Link>
        <a
          v-if="hasContact"
          href="#kontak"
          class="inline-flex items-center min-h-11 px-5 rounded-full bg-selera-600 hover:bg-selera-700 text-white font-display text-[15px] font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-600 focus-visible:ring-offset-2"
        >
          Hubungi kami
        </a>
      </div>
    </div>
  </header>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { asset } from '@/utils/asset'

defineProps({
  dashboardUrl: { type: String, default: null },
  hasContact: { type: Boolean, default: false },
})

const menu = [
  { href: '#fitur', label: 'Fitur' },
  { href: '#cara-kerja', label: 'Cara kerja' },
  { href: '#faq', label: 'FAQ' },
]
</script>
