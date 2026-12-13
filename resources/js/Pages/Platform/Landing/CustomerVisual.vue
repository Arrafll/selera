<template>
  <!-- TODO: ganti dengan screenshot halaman pesan pelanggan kalau sudah ada. -->
  <div aria-hidden="true" class="h-[320px] rounded-[24px] bg-white shadow-card p-6 sm:p-8 flex items-center justify-center gap-4 sm:gap-6 select-none">
    <!-- QR di meja -->
    <div class="shrink-0 rounded-2xl border border-line p-3">
      <div class="grid grid-cols-5 gap-1">
        <span
          v-for="(cell, index) in qr"
          :key="index"
          class="w-3.5 h-3.5 sm:w-4 sm:h-4 rounded-[3px]"
          :class="cell === 2 ? 'bg-selera-600' : cell === 1 ? 'bg-ink' : 'bg-transparent'"
        ></span>
      </div>
    </div>

    <ArrowRightIcon class="shrink-0 w-6 h-6 text-ink-muted" />

    <!-- Keranjang -->
    <div class="w-full max-w-[220px] rounded-2xl border border-line p-4">
      <p class="text-sm font-bold text-ink">Keranjang · Meja 07</p>
      <ul class="mt-3 space-y-1.5 text-xs text-ink">
        <li class="flex justify-between"><span>2x Bakmi Godog</span><span class="text-ink-muted">Rp–</span></li>
        <li class="flex justify-between"><span>1x Es Teh</span><span class="text-ink-muted">Rp–</span></li>
      </ul>
      <span class="mt-3 inline-block px-2.5 py-0.5 rounded-full bg-ok-bg text-green-800 text-xs font-bold">Voucher dipakai</span>
      <div class="mt-3 rounded-full bg-selera-600 text-white text-xs font-bold text-center py-2">Pesan sekarang</div>
    </div>
  </div>
</template>

<script setup>
import { ArrowRightIcon } from '@heroicons/vue/24/outline'

// 0 kosong, 1 hitam, 2 merah: pola QR tiruan 5x5.
const qr = [
  1, 1, 0, 1, 1,
  1, 0, 1, 0, 1,
  0, 1, 2, 1, 0,
  1, 0, 1, 1, 0,
  1, 1, 0, 1, 1,
]
</script>
