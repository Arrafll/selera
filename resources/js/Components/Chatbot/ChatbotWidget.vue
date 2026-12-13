<template>
  <div v-if="available">
    <!-- ── Floating button (sits above the mobile "Lihat Pesanan" bar) ───── -->
    <div
      v-show="!open"
      class="fixed right-4 z-20 flex flex-col items-end gap-2 transition-[bottom] duration-200"
      :class="raised ? 'bottom-24 md:bottom-6' : 'bottom-6'"
    >
      <Transition name="fade">
        <div
          v-if="showTooltip"
          role="status"
          class="relative max-w-[15rem] bg-white text-gray-700 text-sm rounded-2xl shadow-lg border border-brand-100 pl-4 pr-8 py-3"
        >
          Bingung pilih menu? Tanya asisten di sini.
          <button
            type="button"
            class="absolute top-2 right-2 text-gray-400 hover:text-gray-600"
            aria-label="Tutup petunjuk"
            @click="dismissTooltip"
          >
            <XMarkIcon class="w-4 h-4" />
          </button>
          <span class="absolute -bottom-1.5 right-8 w-3 h-3 bg-white border-r border-b border-brand-100 rotate-45" />
        </div>
      </Transition>

      <button
        ref="fabRef"
        type="button"
        class="flex items-center gap-2 bg-brand-700 hover:bg-brand-600 text-white font-semibold
               pl-4 pr-5 py-3 rounded-full shadow-xl transition-colors focus:outline-none
               focus-visible:ring-4 focus-visible:ring-brand-300"
        aria-label="Buka asisten menu"
        aria-haspopup="dialog"
        @click="openSheet"
      >
        <ChatBubbleLeftRightIcon class="w-5 h-5" />
        <span>{{ label }}</span>
      </button>
    </div>

    <!-- ── Bottom sheet ──────────────────────────────────────────────────── -->
    <Transition name="sheet">
      <div v-if="open" class="fixed inset-0 z-40 flex items-end md:justify-end">
        <div class="absolute inset-0 bg-black/40" aria-hidden="true" @click="closeSheet" />

        <div
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          class="sheet-panel relative w-full h-[85dvh] bg-white rounded-t-3xl shadow-2xl flex flex-col overflow-hidden
                 md:w-[26rem] md:h-[min(85dvh,44rem)] md:m-6 md:rounded-3xl"
        >
          <!-- Header -->
          <div class="flex items-center gap-3 px-4 py-3 bg-brand-800 text-white flex-shrink-0">
            <div class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center flex-shrink-0">
              <ChatBubbleLeftRightIcon class="w-5 h-5" />
            </div>
            <div class="flex-1 min-w-0">
              <h2 :id="titleId" class="font-bold leading-tight truncate">{{ restaurantName }}</h2>
              <p class="text-xs text-brand-200 truncate">{{ label }}</p>
            </div>

            <div class="relative">
              <button
                ref="menuButtonRef"
                type="button"
                class="p-2 rounded-full hover:bg-white/15"
                aria-label="Pilihan lain"
                aria-haspopup="menu"
                :aria-expanded="menuOpen"
                @click="menuOpen = !menuOpen"
              >
                <EllipsisVerticalIcon class="w-5 h-5" />
              </button>
              <div
                v-if="menuOpen"
                role="menu"
                class="absolute right-0 mt-1 w-40 bg-white text-gray-700 rounded-xl shadow-lg border border-gray-100 py-1 z-10"
              >
                <button
                  type="button"
                  role="menuitem"
                  class="w-full flex items-center gap-2 px-3 py-2 text-sm hover:bg-brand-50 disabled:opacity-50"
                  :disabled="resetting"
                  @click="restart"
                >
                  <ArrowPathIcon class="w-4 h-4" /> Mulai ulang
                </button>
              </div>
            </div>

            <button
              type="button"
              class="p-2 rounded-full hover:bg-white/15"
              aria-label="Tutup asisten"
              @click="closeSheet"
            >
              <XMarkIcon class="w-6 h-6" />
            </button>
          </div>

          <!-- Messages -->
          <div
            ref="scrollRef"
            class="flex-1 overflow-y-auto px-4 py-4 space-y-3 bg-brand-50/40"
            aria-live="polite"
            @click="menuOpen = false"
          >
            <!-- Greeting (always first, never stored) -->
            <div class="flex">
              <div class="bubble-assistant">{{ greeting }}</div>
            </div>

            <div v-if="!hasUserMessage" class="flex flex-wrap gap-2 pt-1">
              <button
                v-for="chip in chips"
                :key="chip"
                type="button"
                class="text-sm font-medium text-brand-800 bg-white border border-brand-200 hover:bg-brand-100
                       px-3 py-1.5 rounded-full transition-colors disabled:opacity-50"
                :disabled="inputLocked"
                @click="send(chip)"
              >
                {{ chip }}
              </button>
            </div>

            <template v-for="message in messages" :key="message.id">
              <!-- Customer -->
              <div v-if="message.role === 'user'" class="flex justify-end">
                <div class="bubble-user">{{ message.text }}</div>
              </div>

              <!-- Assistant -->
              <div v-else-if="message.kind === 'reply'" class="space-y-2">
                <div class="flex">
                  <div class="bubble-assistant">{{ message.text }}</div>
                </div>

                <div v-if="message.menus?.length" class="flex gap-3 overflow-x-auto pb-1 -mx-4 px-4 snap-x">
                  <div
                    v-for="menu in message.menus"
                    :key="menu.id"
                    class="snap-start w-40 flex-shrink-0 bg-white rounded-2xl border border-brand-100 shadow-sm overflow-hidden"
                  >
                    <div class="h-24 bg-brand-100">
                      <img
                        v-if="menu.image_url"
                        :src="menu.image_url"
                        :alt="menu.name"
                        class="w-full h-full object-cover"
                        loading="lazy"
                      />
                      <div v-else class="w-full h-full flex items-center justify-center text-3xl" aria-hidden="true">🍜</div>
                    </div>
                    <div class="p-3">
                      <p class="text-sm font-semibold text-gray-800 line-clamp-2 min-h-[2.5rem]">{{ menu.name }}</p>
                      <p class="text-sm font-bold text-brand-700 mt-1">{{ formatPrice(menu.price) }}</p>
                      <button
                        type="button"
                        class="mt-2 w-full text-sm font-semibold py-1.5 rounded-xl transition-colors"
                        :class="menu.added
                          ? 'bg-brand-100 text-brand-800 cursor-default'
                          : 'bg-brand-700 hover:bg-brand-600 text-white disabled:opacity-60'"
                        :disabled="menu.added || addingId === menu.id"
                        :aria-label="menu.added ? `${menu.name} sudah ditambahkan` : `Tambah ${menu.name} ke pesanan`"
                        @click="addMenu(menu)"
                      >
                        <template v-if="menu.added">
                          <CheckIcon class="w-4 h-4 inline-block -mt-0.5" /> Ditambahkan
                        </template>
                        <template v-else>{{ addingId === menu.id ? '…' : '+ Tambah' }}</template>
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Model unavailable / other failure -->
              <div v-else-if="message.kind === 'error'" class="flex">
                <div class="bubble-assistant border-red-200 bg-red-50 text-red-700">
                  <p>{{ message.text }}</p>
                  <button
                    v-if="message.retry"
                    type="button"
                    class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-red-700 underline
                           underline-offset-2 disabled:opacity-50"
                    :disabled="inputLocked"
                    @click="retry(message)"
                  >
                    <ArrowPathIcon class="w-4 h-4" /> Coba lagi
                  </button>
                </div>
              </div>

              <!-- Rate limited -->
              <div v-else-if="message.kind === 'limited'" class="flex">
                <div class="bubble-assistant border-brand-200 bg-brand-50 text-brand-900">
                  <p>{{ message.text }}</p>
                  <p v-if="message.until > now" class="mt-1 text-sm font-semibold">
                    Coba lagi dalam {{ formatCountdown(message.until - now) }}.
                  </p>
                  <p v-else class="mt-1 text-sm font-semibold">Silakan bertanya lagi.</p>
                </div>
              </div>
            </template>

            <!-- Typing indicator -->
            <div v-if="sending" class="flex" aria-label="Asisten sedang mengetik">
              <div class="bubble-assistant flex items-center gap-1 py-3">
                <span class="typing-dot" />
                <span class="typing-dot [animation-delay:150ms]" />
                <span class="typing-dot [animation-delay:300ms]" />
              </div>
            </div>
          </div>

          <!-- Toast -->
          <Transition name="fade">
            <div
              v-if="toast"
              role="status"
              class="absolute left-1/2 -translate-x-1/2 bottom-24 bg-gray-900/90 text-white text-sm
                     px-4 py-2 rounded-full shadow-lg whitespace-nowrap"
            >
              {{ toast }}
            </div>
          </Transition>

          <!-- Input -->
          <form class="flex-shrink-0 border-t border-gray-100 bg-white px-3 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]" @submit.prevent="send(draft)">
            <div class="flex items-end gap-2">
              <label :for="inputId" class="sr-only">Tulis pertanyaan</label>
              <textarea
                :id="inputId"
                ref="inputRef"
                v-model="draft"
                rows="1"
                :maxlength="MAX_LENGTH"
                :disabled="inputLocked"
                :placeholder="cooldownActive ? 'Tunggu sebentar…' : 'Tanya soal menu…'"
                :aria-describedby="counterId"
                class="flex-1 resize-none max-h-28 border border-gray-200 rounded-2xl px-3 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-brand-400 disabled:bg-gray-50 disabled:text-gray-400"
                @keydown.enter.exact.prevent="send(draft)"
              />
              <button
                type="submit"
                class="w-10 h-10 flex-shrink-0 flex items-center justify-center rounded-full bg-brand-700
                       hover:bg-brand-600 text-white transition-colors disabled:opacity-40"
                :disabled="inputLocked || !draft.trim()"
                aria-label="Kirim pertanyaan"
              >
                <PaperAirplaneIcon class="w-5 h-5" />
              </button>
            </div>
            <p
              :id="counterId"
              class="text-right text-xs mt-1 pr-12"
              :class="draft.length >= MAX_LENGTH ? 'text-red-500' : 'text-gray-400'"
            >
              {{ draft.length }}/{{ MAX_LENGTH }}
            </p>
          </form>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import axios from 'axios'
import {
  ArrowPathIcon,
  ChatBubbleLeftRightIcon,
  CheckIcon,
  EllipsisVerticalIcon,
  PaperAirplaneIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import { useBranding } from '@/composables/useBranding'
import { useCart } from '@/composables/useCart'
import { useFormat } from '@/composables/useFormat'

const props = defineProps({
  /** The table session: a new QR scan starts a new conversation. */
  tableSessionId: {
    type: String,
    required: true,
  },
  /** True while the mobile "Lihat Pesanan" bar is shown, to sit above it. */
  raised: {
    type: Boolean,
    default: false,
  },
})

const MAX_LENGTH = 500
const TOOLTIP_KEY = 'selera.chatbot.tooltip-seen'
const UNAVAILABLE_TEXT = 'Asisten sedang tidak tersedia. Silakan tanya pelayan.'
const chips = ['Menu paling laris', 'Rekomendasi di bawah 25 ribu', 'Menu untuk 2 orang', 'Jam buka']

const page = usePage()
const branding = useBranding()
const { formatPrice } = useFormat()
const { addToCart } = useCart()

const label = computed(() => page.props.chatbot?.label || 'Asisten')
const restaurantName = computed(() => branding.value.name || 'Restoran')
const greeting = computed(() =>
  `Halo! Saya ${label.value} dari ${restaurantName.value}. Mau cari menu apa hari ini? Pilih salah satu di bawah atau tulis pertanyaanmu.`,
)

const uid = Math.random().toString(36).slice(2, 8)
const titleId = `chatbot-title-${uid}`
const inputId = `chatbot-input-${uid}`
const counterId = `chatbot-counter-${uid}`

// ── State ─────────────────────────────────────────────────────────────────────
const available = ref(true) // false once the server says the chatbot is off (404)
const open = ref(false)
const menuOpen = ref(false)
const showTooltip = ref(false)
const messages = ref([])
const draft = ref('')
const sending = ref(false)
const resetting = ref(false)
const addingId = ref(null)
const cooldownUntil = ref(0)
const now = ref(Date.now())
const toast = ref('')

const fabRef = ref(null)
const inputRef = ref(null)
const scrollRef = ref(null)
const menuButtonRef = ref(null)

const cooldownActive = computed(() => cooldownUntil.value > now.value)
const inputLocked = computed(() => sending.value || resetting.value || cooldownActive.value)
const hasUserMessage = computed(() => messages.value.some((m) => m.role === 'user'))

// ── Messages kept in sessionStorage, per table session (one restaurant) ──────
const storageKey = computed(() => `selera.chatbot.${props.tableSessionId}`)

function loadStored() {
  try {
    const stored = JSON.parse(sessionStorage.getItem(storageKey.value) ?? 'null')
    messages.value = Array.isArray(stored?.messages) ? stored.messages : []
    cooldownUntil.value = Number(stored?.cooldownUntil) || 0
    return stored !== null
  } catch {
    messages.value = []
    return false
  }
}

function saveStored() {
  try {
    sessionStorage.setItem(storageKey.value, JSON.stringify({
      messages: messages.value,
      cooldownUntil: cooldownUntil.value,
    }))
  } catch {
    // Storage full or blocked (private mode): the chat still works, just not after a refresh.
  }
}

watch([messages, cooldownUntil], saveStored, { deep: true })

// ── Open / close ──────────────────────────────────────────────────────────────
let lastFocused = null

async function openSheet() {
  dismissTooltip()
  lastFocused = document.activeElement
  open.value = true
  document.body.style.overflow = 'hidden'
  await nextTick()
  scrollToBottom()
  inputRef.value?.focus()
}

function closeSheet() {
  open.value = false
  menuOpen.value = false
  document.body.style.overflow = ''
  nextTick(() => (lastFocused instanceof HTMLElement ? lastFocused : fabRef.value)?.focus())
}

function onKeydown(event) {
  if (!open.value) return
  if (event.key === 'Tab') return trapFocus(event)
  if (event.key !== 'Escape') return
  if (menuOpen.value) {
    menuOpen.value = false
    menuButtonRef.value?.focus()
    return
  }
  closeSheet()
}

/** Keeps Tab inside the dialog while it is open (aria-modal). */
function trapFocus(event) {
  const dialog = document.querySelector('[role="dialog"][aria-labelledby="' + titleId + '"]')
  if (!dialog) return
  const focusable = [...dialog.querySelectorAll('button, textarea, [href], input, [tabindex]:not([tabindex="-1"])')]
    .filter((el) => !el.disabled && el.offsetParent !== null)
  if (!focusable.length) return
  const first = focusable[0]
  const last = focusable[focusable.length - 1]
  if (event.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && (document.activeElement === last || !dialog.contains(document.activeElement))) {
    event.preventDefault()
    first.focus()
  }
}

// ── Tooltip (first visit only) ────────────────────────────────────────────────
let tooltipTimer = null

function dismissTooltip() {
  showTooltip.value = false
  clearTimeout(tooltipTimer)
}

// ── Sending ───────────────────────────────────────────────────────────────────
let nextId = Date.now()
const newId = () => ++nextId

async function send(text, { retrying = false } = {}) {
  const question = (text ?? '').trim().slice(0, MAX_LENGTH)
  if (!question || inputLocked.value) return

  menuOpen.value = false
  if (!retrying) {
    messages.value.push({ id: newId(), role: 'user', text: question })
    draft.value = ''
  }
  sending.value = true
  scrollToBottom()

  try {
    const { data } = await axios.post(route('chatbot.send'), { message: question }, {
      headers: { Accept: 'application/json' },
    })

    messages.value.push({
      id: newId(),
      role: 'assistant',
      kind: 'reply',
      text: data.reply,
      menus: (data.menus ?? []).map((menu) => ({ ...menu, added: false })),
    })
  } catch (error) {
    handleError(error, question)
  } finally {
    sending.value = false
    scrollToBottom()
    if (open.value) nextTick(() => inputRef.value?.focus())
  }
}

function handleError(error, question) {
  const status = error.response?.status
  const data = error.response?.data ?? {}

  if (status === 404) {
    // Switched off while the sheet was open.
    sessionStorage.removeItem(storageKey.value)
    closeSheet()
    available.value = false
    return
  }

  if (status === 429) {
    const seconds = Math.max(1, Number(data.retry_after) || 60)
    cooldownUntil.value = Date.now() + seconds * 1000
    now.value = Date.now()
    startTicking()
    messages.value.push({
      id: newId(),
      role: 'assistant',
      kind: 'limited',
      text: data.message || 'Terlalu banyak pertanyaan.',
      until: cooldownUntil.value,
    })
    return
  }

  let text = UNAVAILABLE_TEXT
  if (status === 403) text = 'Sesi meja sudah berakhir. Silakan pindai ulang QR code di meja.'
  else if (status === 422) text = data.errors?.message?.[0] ?? 'Pertanyaan tidak valid.'
  else if (status === 503 && data.message) text = data.message

  messages.value.push({
    id: newId(),
    role: 'assistant',
    kind: 'error',
    text,
    // Worth retrying: the model was down, or the network failed.
    retry: status === 503 || status === undefined || status >= 500 ? question : null,
  })
}

function retry(message) {
  messages.value = messages.value.filter((m) => m.id !== message.id)
  send(message.retry, { retrying: true })
}

// ── Restart ───────────────────────────────────────────────────────────────────
async function restart() {
  menuOpen.value = false
  resetting.value = true
  try {
    await axios.post(route('chatbot.reset'), {}, { headers: { Accept: 'application/json' } })
  } catch {
    // Nothing to keep anyway: start over on screen regardless.
  } finally {
    messages.value = []
    draft.value = ''
    resetting.value = false
    nextTick(() => inputRef.value?.focus())
  }
}

// ── Add to cart (same request as the menu page) ───────────────────────────────
function addMenu(menu) {
  if (menu.added || addingId.value) return
  addingId.value = menu.id

  addToCart(menu.id, 1, {
    onSuccess: () => {
      menu.added = true
      showToast(`${menu.name} ditambahkan ke pesanan`)
    },
    onError: (errors) => {
      showToast(errors.menu || errors.menu_id || 'Menu tidak bisa ditambahkan.')
    },
    onFinish: () => {
      addingId.value = null
    },
  })
}

let toastTimer = null

function showToast(text) {
  toast.value = text
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = ''), 2500)
}

// ── Countdown ─────────────────────────────────────────────────────────────────
let ticker = null

function startTicking() {
  if (ticker) return
  ticker = setInterval(() => {
    now.value = Date.now()
    if (!cooldownActive.value) {
      clearInterval(ticker)
      ticker = null
    }
  }, 1000)
}

function formatCountdown(ms) {
  const total = Math.ceil(ms / 1000)
  if (total < 60) return `${total} detik`
  const hours = Math.floor(total / 3600)
  const minutes = Math.floor((total % 3600) / 60)
  const seconds = total % 60
  if (hours > 0) return `${hours} jam ${minutes} menit`
  return `${minutes}:${String(seconds).padStart(2, '0')} menit`
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function scrollToBottom() {
  nextTick(() => {
    const el = scrollRef.value
    if (el) el.scrollTop = el.scrollHeight
  })
}

// ── Lifecycle ─────────────────────────────────────────────────────────────────
onMounted(() => {
  const hadConversation = loadStored()

  // A new table session: make sure the server does not still remember an
  // earlier conversation that is no longer on screen.
  if (!hadConversation) {
    axios.post(route('chatbot.reset'), {}, { headers: { Accept: 'application/json' } }).catch(() => {})
    saveStored()
  }

  if (cooldownActive.value) startTicking()

  try {
    if (!localStorage.getItem(TOOLTIP_KEY)) {
      localStorage.setItem(TOOLTIP_KEY, '1')
      showTooltip.value = true
      tooltipTimer = setTimeout(() => (showTooltip.value = false), 8000)
    }
  } catch {
    // localStorage blocked: skip the tooltip.
  }

  document.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  document.body.style.overflow = ''
  clearInterval(ticker)
  clearTimeout(toastTimer)
  clearTimeout(tooltipTimer)
})
</script>

<style scoped>
@reference "../../../css/app.css";

.bubble-assistant {
  @apply max-w-[85%] bg-white border border-gray-100 text-gray-800 text-sm leading-relaxed
         rounded-2xl rounded-tl-md px-4 py-2.5 shadow-sm whitespace-pre-line;
}

.bubble-user {
  @apply max-w-[85%] bg-brand-700 text-white text-sm leading-relaxed
         rounded-2xl rounded-tr-md px-4 py-2.5 whitespace-pre-line break-words;
}

.typing-dot {
  @apply w-2 h-2 rounded-full bg-brand-400 animate-bounce;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.sheet-enter-active,
.sheet-leave-active {
  transition: opacity 0.25s ease;
}
.sheet-enter-active .sheet-panel,
.sheet-leave-active .sheet-panel {
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.sheet-enter-from,
.sheet-leave-to {
  opacity: 0;
}
.sheet-enter-from .sheet-panel,
.sheet-leave-to .sheet-panel {
  transform: translateY(100%);
}

@media (prefers-reduced-motion: reduce) {
  .sheet-enter-active .sheet-panel,
  .sheet-leave-active .sheet-panel,
  .typing-dot {
    transition: none;
    animation: none;
  }
}
</style>
