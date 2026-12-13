<template>
  <!-- TODO: ganti dengan screenshot laporan penjualan kalau sudah ada. -->
  <div aria-hidden="true" class="h-[320px] rounded-[24px] bg-white shadow-card p-6 sm:p-8 flex flex-col select-none">
    <div class="flex items-center justify-between gap-3">
      <p class="font-display text-[17px] font-extrabold text-ink">Laporan penjualan</p>
      <span class="px-3 py-1 rounded-full bg-ok-bg text-green-800 text-xs font-bold">Ekspor Excel</span>
    </div>

    <!-- Grafik batang 7 hari, CSS saja -->
    <div class="mt-6 flex-1 flex items-end gap-2 sm:gap-3">
      <div v-for="(day, index) in days" :key="day.label" class="flex-1 h-full flex flex-col items-center gap-2">
        <div class="flex-1 w-full flex items-end">
          <div
            class="w-full rounded-t-lg"
            :class="index === days.length - 1 ? 'bg-selera-600' : 'bg-selera-200'"
            :style="{ height: `${day.value}%` }"
          ></div>
        </div>
        <span class="text-xs text-ink-muted">{{ day.label }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
// Tinggi batang dalam persen; contoh, bukan data restoran.
const days = [
  { label: 'Sen', value: 42 },
  { label: 'Sel', value: 55 },
  { label: 'Rab', value: 48 },
  { label: 'Kam', value: 63 },
  { label: 'Jum', value: 70 },
  { label: 'Sab', value: 78 },
  { label: 'Min', value: 88 },
]
</script>
