<template>
  <!-- No title: the tab shows just the platform name, "Selera". -->
  <Head />
  <PlatformLayout :dashboard-url="dashboardUrl">
    <!-- Hero -->
    <section class="bg-white border-b border-gray-200">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-20 sm:py-28 text-center">
        <h1 class="text-5xl sm:text-6xl font-bold tracking-tight text-selera-600">Selera</h1>
        <p class="mt-5 text-lg sm:text-xl text-gray-600 max-w-2xl mx-auto">
          Platform pemesanan lewat QR untuk restoran.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
          <Link
            :href="dashboardUrl ?? route('admin.login')"
            class="px-6 py-3 rounded-lg bg-selera-600 hover:bg-selera-700 text-white font-semibold focus:outline-none focus:ring-2 focus:ring-selera-200"
          >
            {{ dashboardUrl ? 'Ke dashboard' : 'Masuk' }}
          </Link>
          <a
            v-if="hasContact"
            href="#kontak"
            class="px-6 py-3 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 font-semibold focus:outline-none focus:ring-2 focus:ring-selera-200"
            @click.prevent="scrollToContact"
          >
            Hubungi kami
          </a>
        </div>
      </div>
    </section>

    <!-- Features: only what the platform already does -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20" aria-labelledby="fitur">
      <h2 id="fitur" class="text-2xl sm:text-3xl font-bold tracking-tight text-center">Fitur</h2>
      <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div v-for="feature in features" :key="feature.title" class="bg-white rounded-xl border border-gray-200 p-6">
          <div class="w-11 h-11 rounded-lg bg-selera-50 text-selera-500 flex items-center justify-center">
            <component :is="feature.icon" class="w-6 h-6" />
          </div>
          <h3 class="mt-4 font-semibold text-gray-900">{{ feature.title }}</h3>
          <p class="mt-1.5 text-sm text-gray-600">{{ feature.text }}</p>
        </div>
      </div>
    </section>

    <!-- How it works -->
    <section class="bg-white border-y border-gray-200" aria-labelledby="cara-kerja">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
        <h2 id="cara-kerja" class="text-2xl sm:text-3xl font-bold tracking-tight text-center">Cara kerja</h2>
        <ol class="mt-10 grid gap-8 md:grid-cols-3">
          <li v-for="(step, index) in steps" :key="step.title" class="text-center">
            <span class="mx-auto w-10 h-10 rounded-full bg-selera-600 text-white font-semibold flex items-center justify-center">
              {{ index + 1 }}
            </span>
            <h3 class="mt-4 font-semibold text-gray-900">{{ step.title }}</h3>
            <p class="mt-1.5 text-sm text-gray-600">{{ step.text }}</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- Contact: only the details that are configured -->
    <section v-if="hasContact" id="kontak" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20 scroll-mt-20" aria-labelledby="kontak-judul">
      <h2 id="kontak-judul" class="text-2xl sm:text-3xl font-bold tracking-tight text-center">Hubungi kami</h2>
      <p class="mt-3 text-center text-gray-600">Ingin restoran Anda memakai Selera? Kami siap membantu.</p>
      <div class="mt-8 flex flex-wrap justify-center gap-4">
        <a
          v-if="contact.email"
          :href="`mailto:${contact.email}`"
          class="flex items-center gap-3 bg-white rounded-xl border border-gray-200 px-5 py-4 hover:border-selera-300"
        >
          <EnvelopeIcon class="w-6 h-6 text-selera-500" />
          <span>
            <span class="block text-xs text-gray-500">Email</span>
            <span class="block font-medium text-gray-900">{{ contact.email }}</span>
          </span>
        </a>
        <a
          v-if="contact.whatsapp"
          :href="contact.whatsapp.url"
          target="_blank"
          rel="noopener"
          class="flex items-center gap-3 bg-white rounded-xl border border-gray-200 px-5 py-4 hover:border-selera-300"
        >
          <ChatBubbleLeftRightIcon class="w-6 h-6 text-selera-500" />
          <span>
            <span class="block text-xs text-gray-500">WhatsApp</span>
            <span class="block font-medium text-gray-900">{{ contact.whatsapp.label }}</span>
          </span>
        </a>
      </div>
    </section>
  </PlatformLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import {
  ChartBarIcon,
  ChatBubbleLeftRightIcon,
  EnvelopeIcon,
  QrCodeIcon,
  SparklesIcon,
  Squares2X2Icon,
} from '@heroicons/vue/24/outline'
import PlatformLayout from '@/Layouts/PlatformLayout.vue'

const props = defineProps({
  /** { email?, whatsapp?: { label, url } }; empty ones are left out. */
  contact: { type: Object, default: () => ({}) },
  dashboardUrl: { type: String, default: null },
})

const hasContact = computed(() => Boolean(props.contact.email || props.contact.whatsapp))

const features = [
  { icon: QrCodeIcon, title: 'Pesan dari meja', text: 'Pelanggan scan QR di meja lalu memesan langsung dari ponselnya.' },
  { icon: Squares2X2Icon, title: 'Kelola menu dan meja', text: 'Atur menu, kategori, dan meja, lalu cetak QR untuk setiap meja.' },
  { icon: SparklesIcon, title: 'Rekomendasi menu', text: 'Menu unggulan disarankan berdasarkan penilaian pelanggan.' },
  { icon: ChartBarIcon, title: 'Laporan penjualan', text: 'Pantau penjualan dan ekspor laporannya ke Excel.' },
]

const steps = [
  { title: 'Restoran didaftarkan', text: 'Admin Selera mendaftarkan restoran dan membuat akun owner.' },
  { title: 'Owner menyiapkan restoran', text: 'Owner mengatur menu dan mencetak QR untuk setiap meja.' },
  { title: 'Pelanggan memesan', text: 'Pelanggan scan QR di meja lalu memesan.' },
]

function scrollToContact() {
  document.getElementById('kontak')?.scrollIntoView({ behavior: 'smooth' })
}
</script>
