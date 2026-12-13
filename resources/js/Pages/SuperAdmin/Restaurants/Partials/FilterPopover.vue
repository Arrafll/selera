<template>
  <div ref="root" class="relative shrink-0">
    <button
      ref="trigger"
      type="button"
      :class="[
        'h-11 flex items-center gap-2 rounded-xl border bg-white px-4 text-sm font-semibold hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200',
        activeCount ? 'border-ink' : 'border-line',
      ]"
      :aria-expanded="open"
      aria-haspopup="dialog"
      @click="open ? close() : show()"
    >
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <path d="M4 7h16M7 12h10M10 17h4" />
      </svg>
      Filter
      <span v-if="activeCount" class="flex h-5 min-w-5 items-center justify-center rounded-full bg-selera-600 px-1 text-xs font-bold text-white">{{ activeCount }}</span>
    </button>

    <div
      v-if="open"
      ref="panel"
      role="dialog"
      aria-label="Filter restoran"
      class="absolute right-0 top-full z-10 mt-2 w-[260px] rounded-2xl border border-line bg-white p-4 text-left shadow-xl"
    >
      <fieldset>
        <legend class="mb-1 text-xs font-semibold text-ink-muted">Status</legend>
        <label v-for="option in statusOptions" :key="option.value" class="flex h-9 cursor-pointer items-center gap-2 text-sm">
          <input v-model="draft.status" type="radio" name="status" :value="option.value" class="h-4 w-4 accent-selera-600" />
          {{ option.label }}
        </label>
      </fieldset>

      <!-- Table headers are awkward to use on narrow screens. -->
      <fieldset class="mt-3 md:hidden">
        <legend class="mb-1 text-xs font-semibold text-ink-muted">Urutkan</legend>
        <div class="space-y-2">
          <select v-model="draft.sort" aria-label="Kolom urutan" class="h-11 w-full rounded-xl border border-line bg-white px-3 text-sm">
            <option value="name">Nama</option>
            <option value="menus">Menu</option>
            <option value="tables">Meja</option>
            <option value="created_at">Dibuat</option>
          </select>
          <select v-model="draft.dir" aria-label="Arah urutan" class="h-11 w-full rounded-xl border border-line bg-white px-3 text-sm">
            <option value="asc">Naik</option>
            <option value="desc">Turun</option>
          </select>
        </div>
      </fieldset>

      <div class="mt-4 flex items-center justify-between border-t border-line pt-3">
        <Button variant="ghost" @click="reset">Reset</Button>
        <Button @click="apply">Terapkan</Button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { nextTick, onBeforeUnmount, reactive, ref } from 'vue'
import Button from '@/Components/SuperAdmin/Button.vue'

const props = defineProps({
  /** { status, sort, dir } as currently applied. */
  filters: { type: Object, required: true },
  activeCount: { type: Number, required: true },
})

const emit = defineEmits(['apply'])

const statusOptions = [
  { value: 'all', label: 'Semua' },
  { value: 'active', label: 'Aktif' },
  { value: 'inactive', label: 'Nonaktif' },
]

const open = ref(false)
const root = ref(null)
const trigger = ref(null)
const panel = ref(null)
/** Nothing is sent until "Terapkan". */
const draft = reactive({ status: 'all', sort: 'name', dir: 'asc' })

const onKeydown = (event) => event.key === 'Escape' && close()
const onClick = (event) => !root.value.contains(event.target) && close()

async function show() {
  Object.assign(draft, { status: props.filters.status, sort: props.filters.sort, dir: props.filters.dir })
  open.value = true
  document.addEventListener('keydown', onKeydown)
  document.addEventListener('click', onClick, true)
  await nextTick()
  panel.value?.querySelector('input:checked')?.focus()
}

function stopListening() {
  document.removeEventListener('keydown', onKeydown)
  document.removeEventListener('click', onClick, true)
}

function close() {
  open.value = false
  stopListening()
  trigger.value?.focus()
}

function reset() {
  Object.assign(draft, { status: 'all', sort: 'name', dir: 'asc' })
}

function apply() {
  emit('apply', { ...draft })
  close()
}

onBeforeUnmount(stopListening)
</script>
