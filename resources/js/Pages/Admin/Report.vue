<template>
    <AdminLayout title="Laporan">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Laporan Penjualan</h2>
                <p class="text-sm text-gray-500 mt-0.5">Statistik pesanan selesai pada periode terpilih</p>
            </div>
            <button
                @click="doExport"
                :disabled="exporting || !validRange"
                class="bg-brand-700 hover:bg-brand-600 disabled:bg-brand-300 disabled:cursor-not-allowed text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors flex items-center gap-2 self-start"
            >
                <ArrowDownTrayIcon class="w-4 h-4" />
                {{ exporting ? 'Memproses...' : 'Export Excel' }}
            </button>
        </div>

        <!-- Period filter -->
        <div class="bg-white rounded-2xl shadow-sm p-4 mb-5 flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="p in presets"
                    :key="p.key"
                    @click="applyPreset(p.key)"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        activePreset === p.key ? 'bg-brand-700 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200',
                    ]"
                >
                    {{ p.label }}
                </button>
            </div>
            <div class="flex items-center gap-2 lg:ml-auto">
                <input v-model="range.start" @change="onCustomRange" type="date" :max="range.end || undefined"
                    class="border border-gray-200 rounded-xl px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500" />
                <span class="text-gray-400 text-sm">s/d</span>
                <input v-model="range.end" @change="onCustomRange" type="date" :min="range.start || undefined"
                    class="border border-gray-200 rounded-xl px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500" />
            </div>
        </div>

        <p v-if="error" class="text-red-500 text-sm bg-red-50 rounded-lg px-3 py-2 mb-5">{{ error }}</p>

        <div :class="['transition-opacity', loading ? 'opacity-50' : '']">
            <!-- Trend chart -->
            <div class="bg-white rounded-2xl shadow-sm p-6 mb-5">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-base font-semibold text-gray-700">
                        Tren Pendapatan {{ summary.trend.granularity === 'month' ? 'per Bulan' : 'per Hari' }}
                    </h3>
                    <span class="text-xs text-gray-400">{{ summary.kpi.orders }} pesanan</span>
                </div>
                <div v-if="summary.kpi.orders === 0" class="py-10 text-center text-gray-400 text-sm">
                    Tidak ada pesanan selesai pada periode ini
                </div>
                <div v-else class="overflow-x-auto">
                    <div class="flex items-end gap-1.5 h-56" :style="{ minWidth: summary.trend.points.length * 28 + 'px' }">
                        <div v-for="(p, i) in summary.trend.points" :key="i"
                            class="flex-1 flex flex-col items-center justify-end h-full group relative"
                            :title="`${p.label}: ${formatPrice(p.revenue)} (${p.orders} pesanan)`">
                            <div class="w-full bg-brand-500 group-hover:bg-brand-700 rounded-t-md transition-colors"
                                :style="{ height: barHeight(p.revenue, maxRevenue) + '%' }" />
                            <span class="text-[10px] text-gray-400 mt-1 whitespace-nowrap">{{ labelFor(i, p.label) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions table -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <h3 class="text-base font-semibold text-gray-700">Detail Transaksi</h3>
                <input v-model="search" @input="onSearch" type="search" placeholder="Cari nama, telepon, atau ID..."
                    class="border border-gray-200 rounded-xl px-3 py-1.5 text-sm w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-brand-500" />
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b border-gray-100">
                            <th class="py-2 pr-4 font-medium">ID</th>
                            <th class="py-2 pr-4 font-medium">Pelanggan</th>
                            <th class="py-2 pr-4 font-medium">Meja</th>
                            <th class="py-2 pr-4 font-medium">Item</th>
                            <th class="py-2 pr-4 font-medium">Voucher</th>
                            <th class="py-2 pr-4 font-medium text-right">Total</th>
                            <th class="py-2 font-medium">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="tx.data.length === 0">
                            <td colspan="7" class="py-8 text-center text-gray-400">Tidak ada transaksi</td>
                        </tr>
                        <tr v-for="o in tx.data" :key="o.id" class="border-b border-gray-50 align-top">
                            <td class="py-2 pr-4 text-gray-500">#{{ o.id }}</td>
                            <td class="py-2 pr-4">
                                <div class="font-medium text-gray-700">{{ o.customer_name }}</div>
                                <div class="text-xs text-gray-400">{{ o.customer_phone }}</div>
                            </td>
                            <td class="py-2 pr-4">{{ o.table }}</td>
                            <td class="py-2 pr-4 max-w-xs text-gray-600">{{ o.items }}</td>
                            <td class="py-2 pr-4">{{ o.voucher_code }}</td>
                            <td class="py-2 pr-4 text-right font-semibold whitespace-nowrap">{{ formatPrice(o.total_price) }}</td>
                            <td class="py-2 text-gray-500 whitespace-nowrap">{{ o.created_at }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between mt-4 text-sm text-gray-500">
                <span>{{ tx.total }} transaksi</span>
                <div class="flex items-center gap-2">
                    <button @click="loadTransactions(tx.current_page - 1)" :disabled="tx.current_page <= 1"
                        class="px-3 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">‹</button>
                    <span>{{ tx.current_page }} / {{ tx.last_page }}</span>
                    <button @click="loadTransactions(tx.current_page + 1)" :disabled="tx.current_page >= tx.last_page"
                        class="px-3 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">›</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ArrowDownTrayIcon } from '@heroicons/vue/24/outline'
import axios from 'axios'
import * as XLSX from 'xlsx'
import { route } from 'ziggy-js'
import { useBranding } from '@/composables/useBranding'
import { useFormat } from '@/composables/useFormat'

const branding = useBranding()
const { formatPrice } = useFormat()

// ── Period ──────────────────────────────────────────────────────────────
const presets = [
    { key: 'today', label: 'Hari ini' },
    { key: '7d', label: '7 hari' },
    { key: 'month', label: 'Bulan ini' },
    { key: 'lastMonth', label: 'Bulan lalu' },
]

const toYmd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

const range = reactive({ start: '', end: '' })
const activePreset = ref('month')
const validRange = computed(() => range.start && range.end && range.start <= range.end)

function applyPreset(key) {
    const now = new Date()
    let start = now
    let end = now
    if (key === '7d') start = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6)
    if (key === 'month') start = new Date(now.getFullYear(), now.getMonth(), 1)
    if (key === 'lastMonth') {
        start = new Date(now.getFullYear(), now.getMonth() - 1, 1)
        end = new Date(now.getFullYear(), now.getMonth(), 0)
    }
    activePreset.value = key
    range.start = toYmd(start)
    range.end = toYmd(end)
    reload()
}

function onCustomRange() {
    activePreset.value = null
    if (validRange.value) reload()
}

// ── Summary ─────────────────────────────────────────────────────────────
const emptySummary = () => ({
    kpi: { revenue: 0, orders: 0, avg_order: 0, discount: 0, change: { revenue: null, orders: null, avg_order: null, discount: null } },
    trend: { granularity: 'day', points: [] },
})

const summary = ref(emptySummary())
const loading = ref(false)
const error = ref('')

const maxRevenue = computed(() => Math.max(0, ...summary.value.trend.points.map((p) => p.revenue)))

const barHeight = (value, max) => (max > 0 ? Math.max(value > 0 ? 3 : 0, (value / max) * 100) : 0)

// Avoid unreadable x-axis labels on long periods.
function labelFor(i, label) {
    const n = summary.value.trend.points.length
    const step = n > 20 ? Math.ceil(n / 10) : 1
    return i % step === 0 ? label : ''
}

async function loadSummary() {
    const { data } = await axios.get(route('admin.reports.summary'), {
        params: { start_date: range.start, end_date: range.end },
    })
    summary.value = data
}

// ── Transactions ────────────────────────────────────────────────────────
const tx = ref({ data: [], current_page: 1, last_page: 1, total: 0 })
const search = ref('')
let searchTimer = null

async function loadTransactions(page = 1) {
    const { data } = await axios.get(route('admin.reports.transactions'), {
        params: { start_date: range.start, end_date: range.end, search: search.value || undefined, page },
    })
    tx.value = data
}

function onSearch() {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => validRange.value && run(() => loadTransactions(1)), 350)
}

async function run(fn) {
    error.value = ''
    loading.value = true
    try {
        await fn()
    } catch (err) {
        error.value = err.response?.status === 422
            ? Object.values(err.response.data.errors ?? {})[0]?.[0] ?? 'Rentang tanggal tidak valid.'
            : 'Gagal mengambil data. Coba lagi.'
    } finally {
        loading.value = false
    }
}

const reload = () => run(() => Promise.all([loadSummary(), loadTransactions(1)]))

onMounted(() => applyPreset('month'))

// ── Excel export ────────────────────────────────────────────────────────
const exporting = ref(false)

async function doExport() {
    error.value = ''
    exporting.value = true
    try {
        const { data } = await axios.get(route('admin.reports.data'), {
            params: { start_date: range.start, end_date: range.end },
        })
        buildAndDownloadExcel(data)
    } catch (err) {
        error.value = 'Gagal mengekspor data. Coba lagi.'
    } finally {
        exporting.value = false
    }
}

function buildAndDownloadExcel({ orders, total_revenue, total_orders, start_date, end_date }) {
    const titleRows = [
        [`LAPORAN PENJUALAN - ${(branding.value.name ?? 'Selera').toUpperCase()}`],
        [`Periode: ${start_date} s/d ${end_date}`],
        [`Total Pesanan Selesai: ${total_orders}`],
        [`Total Pendapatan: ${formatPrice(total_revenue)}`],
        [],
    ]

    const headers = ['No.', 'ID Pesanan', 'Nama Pelanggan', 'No. Telepon', 'Meja', 'Item Pesanan', 'Voucher', 'Diskon (Rp)', 'Total (Rp)', 'Waktu Pesanan']

    const dataRows = orders.map((o, i) => [
        i + 1,
        o.id,
        o.customer_name,
        o.customer_phone,
        o.table,
        o.items,
        o.voucher_code !== '-' ? o.voucher_code : '',
        o.discount_amount,
        o.total_price,
        o.created_at,
    ])

    const summaryRows = [[], ['', '', '', '', '', '', '', 'TOTAL PENDAPATAN', formatPrice(total_revenue), '']]

    const ws = XLSX.utils.aoa_to_sheet([...titleRows, headers, ...dataRows, ...summaryRows])
    ws['!cols'] = [5, 10, 22, 16, 10, 40, 12, 14, 16, 18].map((wch) => ({ wch }))

    const wb = XLSX.utils.book_new()
    XLSX.utils.book_append_sheet(wb, ws, 'Laporan Penjualan')
    XLSX.writeFile(wb, `laporan-penjualan_${range.start}_sd_${range.end}.xlsx`)
}
</script>
