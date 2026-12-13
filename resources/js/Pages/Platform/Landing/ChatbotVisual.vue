<template>
  <!--
    Tiruan layar asisten (Components/Chatbot/ChatbotWidget.vue) dengan warna platform:
    brand-800 → selera-700, brand-700 → selera-600, brand-50 → selera-50.
    TODO: ganti dengan screenshot asisten kalau sudah ada.
  -->
  <div aria-hidden="true" class="h-[420px] rounded-[24px] bg-selera-50 p-5 sm:p-8 flex justify-center select-none">
    <div class="w-full max-w-[340px] rounded-[24px] bg-white shadow-card border border-line overflow-hidden flex flex-col">
      <!-- Header -->
      <div class="flex items-center gap-3 px-4 py-3 bg-selera-700 text-white">
        <span class="shrink-0 w-8 h-8 rounded-full bg-white/15 flex items-center justify-center">
          <ChatBubbleLeftRightIcon class="w-4 h-4" />
        </span>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-bold leading-tight truncate">Kedai Selera</p>
          <p class="text-[11px] text-selera-100">Asisten</p>
        </div>
        <XMarkIcon class="shrink-0 w-5 h-5" />
      </div>

      <!-- Pesan -->
      <div class="flex-1 overflow-hidden px-3.5 py-3.5 space-y-2.5 bg-selera-50/40">
        <div class="flex">
          <p class="bubble-assistant">Halo! Saya Asisten dari Kedai Selera. Mau cari menu apa hari ini?</p>
        </div>
        <div class="flex justify-end">
          <p class="bubble-user">Rekomendasi di bawah 25 ribu</p>
        </div>
        <div class="flex">
          <p class="bubble-assistant">Ini dua pilihan yang paling sering dipesan:</p>
        </div>

        <!-- Kartu menu, bisa langsung masuk keranjang -->
        <div class="flex gap-2.5">
          <div
            v-for="menu in menus"
            :key="menu.name"
            class="w-[120px] shrink-0 rounded-2xl bg-white border border-line shadow-sm overflow-hidden"
          >
            <div class="h-12" :class="menu.color"></div>
            <div class="p-2">
              <p class="text-[11px] font-semibold text-ink leading-tight truncate">{{ menu.name }}</p>
              <p class="text-[11px] font-bold text-selera-600">Rp–</p>
              <div
                class="mt-1.5 rounded-lg py-1 text-center text-[10px] font-bold"
                :class="menu.added ? 'bg-selera-100 text-selera-700' : 'bg-selera-600 text-white'"
              >
                <template v-if="menu.added">
                  <CheckIcon class="inline-block w-3 h-3 -mt-0.5" /> Ditambahkan
                </template>
                <template v-else>+ Tambah</template>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Input -->
      <div class="flex items-center gap-2 border-t border-line px-3 py-2.5">
        <span class="flex-1 rounded-2xl border border-line px-3 py-1.5 text-xs text-ink-muted">Tanya soal menu…</span>
        <span class="shrink-0 w-8 h-8 rounded-full bg-selera-600 flex items-center justify-center">
          <PaperAirplaneIcon class="w-4 h-4 text-white" />
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ChatBubbleLeftRightIcon, CheckIcon, PaperAirplaneIcon, XMarkIcon } from '@heroicons/vue/24/outline'

// Contoh, bukan data restoran. Kotak warna menggantikan foto menu.
const menus = [
  { name: 'Bakmi Godog', color: 'bg-orange-100', added: true },
  { name: 'Mie Ayam', color: 'bg-selera-100', added: false },
]
</script>

<style scoped>
@reference "../../../../css/app.css";

.bubble-assistant {
  @apply max-w-[85%] bg-white border border-line text-ink text-xs leading-relaxed rounded-2xl rounded-tl-md px-3 py-2 shadow-sm;
}

.bubble-user {
  @apply max-w-[85%] bg-selera-600 text-white text-xs leading-relaxed rounded-2xl rounded-tr-md px-3 py-2;
}
</style>
