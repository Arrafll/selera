<template>
  <component
    :is="href ? Link : as"
    :href="href || undefined"
    :type="!href && as === 'button' ? type : undefined"
    :class="[
      'inline-flex items-center justify-center gap-2 rounded-full px-5 font-display text-sm font-bold cursor-pointer transition-colors',
      'focus:outline-none focus-visible:ring-2 focus-visible:ring-selera-200 disabled:opacity-60 disabled:cursor-default',
      variants[variant],
    ]"
  >
    <ExclamationTriangleIcon v-if="variant === 'danger' || variant === 'warning'" class="w-5 h-5 shrink-0" />
    <slot />
  </component>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline'

defineProps({
  variant: { type: String, default: 'primary', validator: (v) => ['primary', 'secondary', 'danger', 'warning', 'ghost'].includes(v) },
  /** Renders an Inertia link instead of a button. */
  href: { type: String, default: '' },
  as: { type: String, default: 'button' },
  type: { type: String, default: 'button' },
})

const variants = {
  primary: 'h-12 bg-selera-600 hover:bg-selera-700 text-white shadow-cta',
  secondary: 'h-11 border border-line bg-white text-ink hover:bg-surface',
  // Dangerous actions stay outlined, never a filled red button.
  danger: 'h-11 border border-gray-300 bg-white text-ink hover:bg-surface',
  // Reversible but disruptive actions, such as taking a restaurant offline.
  warning: 'h-11 border border-warn/30 bg-warn-bg text-warn hover:border-warn',
  ghost: 'h-11 text-ink hover:bg-surface',
}
</script>
