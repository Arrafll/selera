<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.esc="$emit('cancel')">
      <div class="absolute inset-0 bg-gray-900/40" @click="$emit('cancel')" />
      <div
        ref="panel"
        role="alertdialog"
        aria-modal="true"
        :aria-labelledby="`${id}-title`"
        :aria-describedby="`${id}-body`"
        tabindex="-1"
        class="relative w-full max-w-md bg-white rounded-xl border border-gray-200 shadow-xl p-6 focus:outline-none"
      >
        <div class="flex gap-4">
          <div :class="['shrink-0 w-10 h-10 rounded-full flex items-center justify-center', danger ? 'bg-selera-50 text-selera-600' : 'bg-gray-100 text-gray-600']">
            <ExclamationTriangleIcon class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <h2 :id="`${id}-title`" class="text-base font-semibold text-gray-900">{{ title }}</h2>
            <div :id="`${id}-body`" class="mt-1 text-sm text-gray-600"><slot /></div>
          </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100" @click="$emit('cancel')">
            Batal
          </button>
          <!-- Dangerous actions stay outlined, never a filled coral button. -->
          <button
            type="button"
            :disabled="processing"
            :class="[
              'px-4 py-2 text-sm font-semibold rounded-lg border disabled:opacity-60',
              danger
                ? 'border-selera-300 text-selera-700 hover:bg-selera-50'
                : 'border-transparent bg-selera-600 hover:bg-selera-700 text-white',
            ]"
            @click="$emit('confirm')"
          >
            {{ processing ? 'Memproses...' : confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { nextTick, ref, useId, watch } from 'vue'
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, required: true },
  confirmLabel: { type: String, default: 'Ya, lanjutkan' },
  danger: { type: Boolean, default: false },
  processing: { type: Boolean, default: false },
})

defineEmits(['confirm', 'cancel'])

const id = useId()
const panel = ref(null)

// Focus the dialog so Escape works right away.
watch(() => props.open, async (open) => {
  if (open) {
    await nextTick()
    panel.value?.focus()
  }
})
</script>
