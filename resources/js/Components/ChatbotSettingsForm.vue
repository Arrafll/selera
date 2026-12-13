<template>
  <form class="bg-white rounded-2xl shadow-sm p-6 w-full h-full flex flex-col gap-4" @submit.prevent="submit">
    <div>
      <h2 class="text-sm font-semibold text-gray-800">Asisten (chatbot)</h2>
      <p class="text-xs text-gray-500 mt-0.5">
        Tombol tanya-jawab menu untuk pelanggan di halaman pemesanan meja.
      </p>
    </div>

    <p
      v-if="!settings.available"
      class="text-xs bg-brand-50 border border-brand-200 text-brand-900 rounded-xl px-3 py-2"
    >
      Asisten belum dibuka oleh platform Selera. Pengaturan disimpan dan berlaku begitu dibuka.
    </p>

    <div class="space-y-4 flex-1">
      <!-- Settings -->
      <div class="space-y-4">
        <div class="flex items-center justify-between gap-4">
          <span id="chatbot-enabled-label" class="text-sm font-medium text-gray-700">Aktifkan asisten</span>
          <button
            type="button"
            role="switch"
            :aria-checked="form.chatbot_enabled"
            aria-labelledby="chatbot-enabled-label"
            class="relative inline-flex h-6 w-11 flex-shrink-0 rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400"
            :class="form.chatbot_enabled ? 'bg-brand-700' : 'bg-gray-300'"
            @click="form.chatbot_enabled = !form.chatbot_enabled"
          >
            <span
              class="inline-block h-5 w-5 mt-0.5 rounded-full bg-white shadow transition-transform"
              :class="form.chatbot_enabled ? 'translate-x-5.5' : 'translate-x-0.5'"
            />
          </button>
        </div>
        <p v-if="form.errors.chatbot_enabled" class="text-red-500 text-xs">{{ form.errors.chatbot_enabled }}</p>

        <div>
          <label for="chatbot_label" class="block text-sm font-medium text-gray-700 mb-1">Label tombol</label>
          <input
            id="chatbot_label"
            v-model="form.chatbot_label"
            type="text"
            maxlength="30"
            placeholder="Asisten"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400"
          />
          <p class="text-gray-400 text-xs mt-1">
            Maksimal 30 karakter ({{ form.chatbot_label.length }}/30). Kosongkan untuk memakai "Asisten".
          </p>
          <p v-if="form.errors.chatbot_label" class="text-red-500 text-xs mt-1">{{ form.errors.chatbot_label }}</p>
        </div>
      </div>

      <!-- Usage -->
      <div class="border border-gray-100 rounded-xl p-4 bg-gray-50">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">
          Pemakaian {{ settings.usage_days }} hari terakhir
        </p>
        <dl class="grid grid-cols-3 gap-3 text-center">
          <div>
            <dt class="text-xs text-gray-500">Pertanyaan</dt>
            <dd class="text-xl font-bold text-gray-800 tabular-nums">{{ number(settings.usage.questions) }}</dd>
          </div>
          <div>
            <dt class="text-xs text-gray-500">Tidak terjawab</dt>
            <dd class="text-xl font-bold text-gray-800 tabular-nums">{{ percent(settings.usage.fallback_percent) }}</dd>
          </div>
          <div>
            <dt class="text-xs text-gray-500">Gangguan</dt>
            <dd class="text-xl font-bold text-gray-800 tabular-nums">{{ percent(settings.usage.error_percent) }}</dd>
          </div>
        </dl>
        <p v-if="settings.usage.limited" class="text-xs text-gray-500 mt-3">
          {{ number(settings.usage.limited) }} kali pelanggan kena batas pertanyaan.
        </p>
        <p class="text-xs text-gray-500 mt-3">
          Kuota harian: <span class="font-semibold text-gray-700">{{ number(settings.daily_quota) }} pertanyaan</span>
          untuk semua meja. Diatur oleh platform Selera.
        </p>
      </div>
    </div>

    <button
      type="submit"
      :disabled="form.processing || !form.isDirty"
      class="w-full py-2 bg-brand-700 hover:bg-brand-600 rounded-xl disabled:opacity-60 text-white text-sm font-semibold"
    >
      {{ form.processing ? 'Menyimpan...' : 'Simpan Asisten' }}
    </button>
  </form>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

const props = defineProps({
  settings: { type: Object, required: true },
})

const form = useForm({
  chatbot_enabled: props.settings.enabled,
  chatbot_label: props.settings.label ?? 'Asisten',
})

const number = (n) => new Intl.NumberFormat('id-ID').format(n ?? 0)
const percent = (n) => `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(n ?? 0)}%`

function submit() {
  form.put(route('admin.chatbot.update'), {
    preserveScroll: true,
    onSuccess: () => {
      form.chatbot_label = form.chatbot_label.trim() || 'Asisten'
      form.defaults()
    },
  })
}
</script>
