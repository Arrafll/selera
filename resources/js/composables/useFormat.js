import { usePage } from '@inertiajs/vue3'

export function useFormat() {
  const formatPrice = (price) => {
    return new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0,
    }).format(price)
  }

  const formatDate = (date) => {
    if (!date) return '-'
    const d = new Date(date)
    const day = d.getDate()
    const month = d.toLocaleString('id-ID', { month: 'long' })
    const year = d.getFullYear()
    const hours = String(d.getHours()).padStart(2, '0')
    const minutes = String(d.getMinutes()).padStart(2, '0')
    return `${day} ${month} ${year} pukul ${hours}.${minutes}`
  }

  const formatTime = (date) => {
    if (!date) return '-'
    return new Intl.DateTimeFormat('id-ID', {
      hour: '2-digit',
      minute: '2-digit',
    }).format(new Date(date))
  }

  /** e.g. "2 jam lalu"; older than a month falls back to the date. */
  const formatRelative = (date, empty = '-') => {
    if (!date) return empty
    const seconds = Math.max(0, Math.round((Date.now() - new Date(date).getTime()) / 1000))
    if (seconds < 60) return 'baru saja'
    const units = [
      [60 * 60, 60, 'menit'],
      [60 * 60 * 24, 60 * 60, 'jam'],
      [60 * 60 * 24 * 30, 60 * 60 * 24, 'hari'],
    ]
    for (const [limit, size, label] of units) {
      if (seconds < limit) return `${Math.floor(seconds / size)} ${label} lalu`
    }
    return formatShortDate(date)
  }

  /** e.g. "8 Des 2026". */
  const formatShortDate = (date) => {
    if (!date) return '-'
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(date))
  }

  return {
    formatPrice,
    formatDate,
    formatTime,
    formatRelative,
    formatShortDate,
  }
}
