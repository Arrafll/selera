<template>
  <!-- No own title: app.js then shows siteName, which the controller sets to the page title. -->
  <Head />

  <!-- Not in PlatformLayout: this page has its own header (anchor menu, not sticky) and footer. -->
  <div class="min-h-screen flex flex-col bg-white font-platform text-ink">
    <SiteHeader :dashboard-url="dashboardUrl" :has-contact="hasContact" />

    <main class="flex-1">
      <!-- Hero -->
      <section id="top" aria-labelledby="hero-judul">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8 pt-[72px] pb-20 grid gap-12 lg:grid-cols-2 lg:items-center">
          <div>
            <h1
              id="hero-judul"
              class="font-display text-[38px] leading-[44px] sm:text-[52px] sm:leading-[58px] font-black tracking-tight"
            >
              Pelanggan pesan dari meja, dapur langsung tahu.
            </h1>
            <!-- Moto Selera -->
            <p class="mt-4 font-display text-xl sm:text-2xl font-extrabold text-selera-600">
              Kelola Cerdas, Layani Berkualitas.
            </p>
            <p class="mt-4 text-lg text-ink-muted max-w-xl">
              Selera membantu restoranmu menerima pesanan lewat QR di setiap meja, mengelola menu, dan memantau penjualan
              dari satu panel.
            </p>
            <ul class="mt-6 space-y-2.5">
              <li v-for="point in heroPoints" :key="point" class="flex items-start gap-2.5">
                <CheckCircleIcon class="shrink-0 mt-0.5 w-5 h-5 text-ok" aria-hidden="true" />
                <span>{{ point }}</span>
              </li>
            </ul>
            <div class="mt-8 flex flex-wrap gap-3">
              <a
                v-if="hasContact"
                href="#kontak"
                class="inline-flex items-center h-[52px] px-7 rounded-full bg-selera-600 hover:bg-selera-700 text-white font-display font-bold shadow-cta focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-600 focus-visible:ring-offset-2"
              >
                Hubungi kami
              </a>
              <a
                href="#fitur"
                class="inline-flex items-center h-[52px] px-7 rounded-full font-display font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-600 focus-visible:ring-offset-2"
                :class="hasContact
                  ? 'border border-gray-300 bg-white hover:bg-surface text-ink'
                  : 'bg-selera-600 hover:bg-selera-700 text-white shadow-cta'"
              >
                Lihat fitur
              </a>
            </div>
          </div>

          <HeroVisual />
        </div>
      </section>

      <!-- Fitur -->
      <section id="fitur" class="bg-surface" aria-labelledby="fitur-judul">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8 py-[88px]">
          <div class="max-w-2xl mx-auto text-center">
            <h2 id="fitur-judul" class="font-display text-[30px] leading-tight sm:text-[38px] font-black tracking-tight">
              Satu aplikasi untuk pelanggan, kasir, dan pemilik
            </h2>
            <p class="mt-4 text-lg text-ink-muted">Setiap orang di restoranmu melihat bagian yang memang mereka butuhkan.</p>
          </div>

          <div class="mt-16 space-y-16 lg:space-y-20">
            <div
              v-for="(feature, index) in features"
              :key="feature.label"
              class="grid gap-8 lg:gap-16 lg:grid-cols-2 lg:items-center"
            >
              <!-- Text first in the DOM, so it stays on top when stacked. -->
              <div :class="index % 2 === 1 ? 'lg:order-2' : ''">
                <p class="text-[13px] font-bold uppercase tracking-wider text-selera-600">{{ feature.label }}</p>
                <h3 class="mt-3 font-display text-[26px] leading-tight sm:text-[30px] font-black tracking-tight">
                  {{ feature.title }}
                </h3>
                <ul class="mt-5 space-y-2.5">
                  <li v-for="point in feature.points" :key="point" class="flex items-start gap-2.5">
                    <CheckCircleIcon class="shrink-0 mt-0.5 w-5 h-5 text-ok" aria-hidden="true" />
                    <span>{{ point }}</span>
                  </li>
                </ul>
              </div>
              <component :is="feature.visual" :class="index % 2 === 1 ? 'lg:order-1' : ''" />
            </div>
          </div>

        </div>
      </section>

      <!-- Cara kerja -->
      <section id="cara-kerja" class="bg-white" aria-labelledby="cara-kerja-judul">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8 py-[88px]">
          <h2 id="cara-kerja-judul" class="font-display text-[30px] leading-tight sm:text-[38px] font-black tracking-tight text-center">
            Mulai dalam tiga langkah
          </h2>

          <ol class="mt-12 grid gap-8 md:grid-cols-3">
            <li v-for="(step, index) in steps" :key="step.number" class="border-t-[3px] pt-6" :class="stepBorders[index]">
              <p class="font-display text-lg font-black text-selera-600">{{ step.number }}</p>
              <h3 class="mt-2 font-display text-xl font-extrabold">{{ step.title }}</h3>
              <p class="mt-2 text-ink-muted">{{ step.text }}</p>
            </li>
          </ol>

          <h3 class="sr-only">Untuk siapa</h3>
          <ul class="mt-14 grid gap-4 md:grid-cols-3">
            <li v-for="audience in audiences" :key="audience.title" class="rounded-2xl bg-surface p-6">
              <p class="font-display font-extrabold">{{ audience.title }}</p>
              <p class="mt-1.5 text-ink-muted">{{ audience.text }}</p>
            </li>
          </ul>
        </div>
      </section>

      <!-- FAQ -->
      <section id="faq" class="bg-surface" aria-labelledby="faq-judul">
        <div class="mx-auto max-w-[920px] px-5 sm:px-8 py-[88px]">
          <h2 id="faq-judul" class="font-display text-[30px] leading-tight sm:text-[38px] font-black tracking-tight text-center">
            Pertanyaan yang sering muncul
          </h2>
          <div class="mt-10 space-y-3">
            <details v-for="(item, index) in faq" :key="item.question" :open="index === 0" class="group rounded-2xl bg-white">
              <summary
                class="list-none [&::-webkit-details-marker]:hidden cursor-pointer min-h-11 px-6 py-5 flex items-center justify-between gap-4 rounded-2xl font-display font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-600"
              >
                {{ item.question }}
                <ChevronDownIcon class="shrink-0 w-5 h-5 text-ink-muted transition-transform group-open:rotate-180" aria-hidden="true" />
              </summary>
              <p class="px-6 pb-5 -mt-1 text-ink-muted">{{ item.answer }}</p>
            </details>
          </div>
        </div>
      </section>

      <!-- Kontak: only when an email is configured -->
      <section v-if="hasContact" id="kontak" aria-labelledby="kontak-judul">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8 pb-[88px] pt-[88px]">
          <div class="rounded-[32px] bg-selera-600 px-6 py-12 sm:px-12 sm:py-14 text-center">
            <h2 id="kontak-judul" class="font-display text-[30px] leading-tight sm:text-[38px] font-black tracking-tight text-white">
              Mau pakai Selera di restoranmu?
            </h2>
            <p class="mt-3 text-lg text-white">Ceritakan sedikit tentang restoranmu. Kami bantu siapkan dari awal.</p>
            <a
              :href="contactUrl"
              class="mt-8 inline-flex items-center gap-2.5 h-[52px] px-7 rounded-full bg-white hover:bg-selera-50 text-selera-600 font-display font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-selera-600"
            >
              <EnvelopeIcon class="w-5 h-5" aria-hidden="true" />
              Hubungi kami
            </a>
          </div>
        </div>
      </section>
    </main>

    <footer class="border-t border-line">
      <div class="mx-auto max-w-[1320px] px-5 sm:px-8 py-6 text-center text-sm text-ink-muted">
        <p>© {{ year }} Selera</p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import { ChevronDownIcon, EnvelopeIcon } from '@heroicons/vue/24/outline'
import { CheckCircleIcon } from '@heroicons/vue/24/solid'
import '@fontsource-variable/inter'
import SiteHeader from './Landing/SiteHeader.vue'
import HeroVisual from './Landing/HeroVisual.vue'
import CustomerVisual from './Landing/CustomerVisual.vue'
import CashierVisual from './Landing/CashierVisual.vue'
import OwnerVisual from './Landing/OwnerVisual.vue'
import ChatbotVisual from './Landing/ChatbotVisual.vue'

const props = defineProps({
  contactEmail: { type: String, default: null },
  /** mailto link with subject; null when no email is configured. */
  contactUrl: { type: String, default: null },
  /** Set when logged in: the dashboard of the user's role. */
  dashboardUrl: { type: String, default: null },
})

// Every "Hubungi kami" needs a working link: no email, no button.
const hasContact = computed(() => Boolean(props.contactEmail && props.contactUrl))

const heroPoints = [
  'Tanpa install aplikasi, cukup scan QR',
  'Pesanan baru langsung muncul di panel kasir',
  'Laporan penjualan siap diekspor ke Excel',
]

const features = [
  {
    label: 'Untuk pelanggan',
    title: 'Scan, pilih, pesan. Tanpa antre ke kasir.',
    points: [
      'QR unik di setiap meja, nomor meja terisi otomatis',
      'Menu per kategori dengan foto dan harga',
      'Rekomendasi menu unggulan berdasarkan penilaian pelanggan',
      'Pakai voucher langsung di keranjang',
    ],
    visual: CustomerVisual,
  },
  {
    label: 'Untuk kasir dan dapur',
    title: 'Pesanan masuk tanpa perlu dicatat ulang.',
    points: [
      'Notifikasi saat ada pesanan baru',
      'Nomor meja dan detail pesanan sudah lengkap',
      'Ubah status pesanan dari baru sampai selesai',
    ],
    visual: CashierVisual,
  },
  {
    label: 'Untuk pemilik',
    title: 'Atur menu dan pantau penjualan dari satu panel.',
    points: [
      'Tambah menu, kategori, dan voucher kapan saja',
      'Buat meja dan cetak QR-nya sendiri',
      'Laporan penjualan harian, ekspor ke Excel',
    ],
    visual: OwnerVisual,
  },
  {
    label: 'Asisten menu',
    title: 'Bingung pilih menu? Pelanggan tinggal tanya.',
    points: [
      'Asisten menjawab pertanyaan soal menu langsung dari halaman pesan',
      'Rekomendasi sesuai budget, jumlah orang, atau menu paling laris',
      'Menu yang disarankan bisa langsung ditambahkan ke keranjang',
      'Pemilik atur nama asisten dan pantau pemakaiannya',
    ],
    visual: ChatbotVisual,
  },
]

const stepBorders = ['border-selera-600', 'border-selera-300', 'border-selera-200']

const steps = computed(() => [
  {
    number: '01',
    title: hasContact.value ? 'Hubungi tim Selera' : 'Daftarkan restoranmu',
    text: 'Kami daftarkan restoranmu dan buatkan akun pemilik.',
  },
  { number: '02', title: 'Isi menu, buat meja', text: 'Masukkan menu dan harga, lalu cetak QR untuk setiap meja.' },
  { number: '03', title: 'Terima pesanan', text: 'Pelanggan scan QR di meja, pesanan langsung masuk ke panelmu.' },
])

const audiences = [
  { title: 'Warung dan kedai', text: 'Kurangi antre di kasir saat jam ramai.' },
  { title: 'Kafe', text: 'Pelanggan pesan lagi tanpa harus ke kasir.' },
  { title: 'Restoran keluarga', text: 'Pesanan banyak meja tercatat rapi per meja.' },
]

// Without an email the answers must not point to a "Hubungi kami" that is not there.
const faq = computed(() => [
  {
    question: 'Apakah pelanggan perlu install aplikasi?',
    answer: 'Tidak. Pelanggan cukup scan QR di meja, lalu memesan dari browser di HP mereka.',
  },
  {
    question: 'Perangkat apa yang dibutuhkan restoran?',
    answer:
      'HP, tablet, atau laptop dengan browser untuk membuka panel. Pelanggan memakai HP mereka sendiri. Printer dibutuhkan untuk mencetak QR meja.',
  },
  {
    question: 'Bagaimana cara mulai memakai Selera?',
    answer: hasContact.value
      ? 'Klik Hubungi kami. Tim Selera akan mendaftarkan restoranmu dan mengirimkan akun pemilik.'
      : 'Tim Selera akan mendaftarkan restoranmu dan mengirimkan akun pemilik.',
  },
  {
    question: 'Berapa biayanya?',
    answer: hasContact.value
      ? 'Hubungi kami untuk informasi paket.'
      : 'Informasi paket diberikan oleh tim Selera saat pendaftaran.',
  },
])

const year = new Date().getFullYear()

// Smooth anchor scrolling, but only when the visitor has not asked for less motion
// (motion-safe:). Set on <html> while this page is open; app.css stays untouched.
const smoothScroll = 'motion-safe:scroll-smooth'

onMounted(() => document.documentElement.classList.add(smoothScroll))
onBeforeUnmount(() => document.documentElement.classList.remove(smoothScroll))
</script>
