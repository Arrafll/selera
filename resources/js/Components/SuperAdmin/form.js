export const inputClass =
  'w-full h-11 rounded-xl border border-gray-300 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-selera-200 focus:border-selera-400'

/** Matches the server rule: lowercase letters and digits, single hyphens. */
export function slugify(text) {
  return text
    .normalize('NFKD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 100)
    .replace(/-+$/, '')
}

export const HEX_PATTERN = /^#[0-9a-fA-F]{6}$/

/** WCAG contrast of white text on a hex colour; same formula as App\Support\Branding. */
export function contrastWithWhite(hex) {
  if (!HEX_PATTERN.test(hex)) return 0
  const [r, g, b] = [1, 3, 5].map((i) => {
    const v = parseInt(hex.slice(i, i + 2), 16) / 255
    return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4
  })
  return 1.05 / (0.2126 * r + 0.7152 * g + 0.0722 * b + 0.05)
}
