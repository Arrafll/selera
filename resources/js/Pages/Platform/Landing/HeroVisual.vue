<template>
  <!--
    TODO: ganti ilustrasi ini dengan screenshot asli kalau sudah ada, misalnya:
    <img :src="asset('/images/landing/hero.png')" alt="" class="w-full rounded-[32px]" />
    Komponen ini hanya hiasan (aria-hidden), jadi Landing.vue tidak perlu diubah.
  -->
  <div aria-hidden="true" class="relative h-[560px] sm:h-[520px] rounded-[32px] bg-selera-50 select-none">
    <!-- Panel kasir di jendela browser -->
    <div
      class="absolute top-6 right-4 left-4 sm:top-8 sm:right-8 sm:left-[120px] lg:left-[136px] rounded-2xl bg-white shadow-card border border-line overflow-hidden"
    >
      <div class="h-9 px-4 flex items-center gap-1.5 border-b border-line bg-surface">
        <span class="w-2.5 h-2.5 rounded-full bg-selera-300"></span>
        <span class="w-2.5 h-2.5 rounded-full bg-yellow-300"></span>
        <span class="w-2.5 h-2.5 rounded-full bg-emerald-300"></span>
        <span class="ml-3 h-5 flex-1 max-w-48 rounded-full bg-white border border-line"></span>
      </div>
      <div class="p-5">
        <div class="flex items-center justify-between">
          <p class="font-display text-[17px] font-extrabold text-ink">Pesanan masuk</p>
          <span class="px-2.5 py-0.5 rounded-full bg-selera-600 text-white text-xs font-bold">2 baru</span>
        </div>
        <ul class="mt-4 space-y-2.5">
          <li
            v-for="order in orders"
            :key="order.table"
            class="flex items-center justify-between gap-3 rounded-xl border border-line px-4 py-3"
          >
            <div class="min-w-0">
              <p class="text-sm font-bold text-ink">Meja {{ order.table }}</p>
              <p class="text-xs text-ink-muted truncate">{{ order.items }}</p>
            </div>
            <span
              class="shrink-0 px-2.5 py-0.5 rounded-full text-xs font-bold"
              :class="order.status === 'Baru' ? 'bg-warn-bg text-warn' : 'bg-ok-bg text-green-800'"
            >
              {{ order.status }}
            </span>
          </li>
        </ul>
      </div>
    </div>

    <!-- Halaman menu di HP pelanggan -->
    <div class="absolute bottom-4 left-4 sm:bottom-6 sm:left-6 lg:-left-8 w-[200px] h-[380px] rounded-[34px] bg-ink p-2 shadow-xl">
      <div class="relative h-full rounded-[27px] bg-white overflow-hidden flex flex-col">
        <span class="absolute top-1.5 left-1/2 -translate-x-1/2 w-16 h-4 rounded-full bg-ink"></span>
        <div class="px-3 pt-7">
          <p class="text-[10px] font-bold text-selera-600">Meja 07</p>
          <p class="font-display text-[15px] font-extrabold text-ink leading-tight">Mau makan apa?</p>
          <div class="mt-2 flex gap-1">
            <span
              v-for="category in categories"
              :key="category"
              class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
              :class="category === 'Mie' ? 'bg-selera-600 text-white' : 'bg-surface text-ink'"
            >
              {{ category }}
            </span>
          </div>
        </div>
        <div class="mt-2.5 px-3 grid grid-cols-2 gap-2">
          <div v-for="item in menu" :key="item.name" class="rounded-lg border border-line p-1">
            <div class="h-12 rounded-md" :class="item.color"></div>
            <p class="mt-1 text-[10px] font-semibold text-ink leading-tight truncate">{{ item.name }}</p>
            <p class="text-[10px] text-ink-muted">Rp–</p>
          </div>
        </div>
        <div class="mt-auto p-2.5">
          <div class="rounded-full bg-selera-600 text-white text-[10px] font-bold text-center py-2">
            Lihat keranjang · 3 item
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const orders = [
  { table: '07', items: '2x Bakmi Godog, 1x Es Teh', status: 'Baru' },
  { table: '03', items: '1x Nasi Goreng, 2x Es Jeruk', status: 'Baru' },
  { table: '11', items: '3x Mie Ayam, 3x Teh Hangat', status: 'Diproses' },
]

const categories = ['Mie', 'Nasi', 'Minum']

// Kotak warna hangat sebagai pengganti foto menu.
const menu = [
  { name: 'Bakmi Godog', color: 'bg-orange-100' },
  { name: 'Bakmi Goreng', color: 'bg-orange-200' },
  { name: 'Mie Ayam', color: 'bg-selera-100' },
  { name: 'Mie Rebus', color: 'bg-yellow-200' },
]
</script>
