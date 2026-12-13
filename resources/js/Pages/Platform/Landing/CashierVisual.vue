<template>
  <!-- TODO: ganti dengan screenshot panel kasir kalau sudah ada. -->
  <div aria-hidden="true" class="h-[320px] rounded-[24px] bg-white shadow-card p-6 sm:p-8 flex flex-col justify-center gap-5 select-none">
    <div class="flex items-center gap-4 rounded-2xl border border-line p-4">
      <span class="shrink-0 w-11 h-11 rounded-xl bg-selera-600 flex items-center justify-center">
        <BellIcon class="w-6 h-6 text-white" />
      </span>
      <div class="min-w-0">
        <p class="text-sm font-bold text-ink">Pesanan baru dari Meja 07</p>
        <p class="text-xs text-ink-muted truncate">2x Bakmi Godog, 1x Es Teh · baru saja</p>
      </div>
    </div>

    <div class="grid grid-cols-3 gap-3">
      <div v-for="status in statuses" :key="status.label" class="rounded-2xl p-4" :class="status.box">
        <p class="text-xs font-bold" :class="status.text">{{ status.label }}</p>
        <p class="mt-1 font-display text-[28px] leading-none font-black" :class="status.text">{{ status.count }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { BellIcon } from '@heroicons/vue/24/outline'

// Angka contoh, bukan data restoran.
const statuses = [
  { label: 'Baru', count: 3, box: 'bg-warn-bg', text: 'text-warn' },
  { label: 'Diproses', count: 5, box: 'bg-selera-50', text: 'text-selera-700' },
  { label: 'Selesai', count: 24, box: 'bg-ok-bg', text: 'text-green-800' },
]
</script>
