<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4 font-platform text-ink" @keydown.esc="$emit('cancel')">
      <div class="absolute inset-0 bg-gray-900/40" @click="$emit('cancel')" />
      <div
        ref="panel"
        role="alertdialog"
        aria-modal="true"
        :aria-labelledby="`${id}-title`"
        :aria-describedby="`${id}-body`"
        tabindex="-1"
:class="['relative w-full max-w-md bg-white rounded-2xl shadow-xl p-6 focus:outline-none', warning && 'border-t-4 border-warn']"
      >
        <div class="flex gap-4">
          <div :class="['shrink-0 w-10 h-10 rounded-full flex items-center justify-center', warning ? 'bg-warn-bg text-warn' : danger ? 'bg-selera-50 text-selera-600' : 'bg-gray-100 text-gray-600']">
            <ExclamationTriangleIcon class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <h2 :id="`${id}-title`" class="font-display text-xl font-extrabold text-ink">{{ title }}</h2>
            <div :id="`${id}-body`" class="mt-1 text-sm text-ink-muted"><slot /></div>
          </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
          <Button variant="ghost" @click="$emit('cancel')">Batal</Button>
          <Button :variant="warning ? 'warning' : danger ? 'danger' : 'primary'" :disabled="processing" @click="$emit('confirm')">
            {{ processing ? 'Memproses...' : confirmLabel }}
          </Button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { nextTick, ref, useId, watch } from 'vue'
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline'
import Button from '@/Components/SuperAdmin/Button.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, required: true },
  confirmLabel: { type: String, default: 'Ya, lanjutkan' },
  danger: { type: Boolean, default: false },
  // Warning colours, for actions that can be undone but disrupt customers.
  warning: { type: Boolean, default: false },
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
