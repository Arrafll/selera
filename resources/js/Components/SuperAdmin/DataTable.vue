<template>
  <!-- Wraps a plain <thead> and <tbody>. -->
  <div class="overflow-x-auto">
    <table
      class="w-full text-sm text-left [&_thead]:bg-surface [&_th]:px-4 [&_th]:py-3 [&_th]:text-xs [&_th]:font-semibold [&_th]:text-ink-muted [&_td]:px-4 [&_td]:py-3 [&_td]:border-b [&_td]:border-line [&_th:first-child]:pl-6 [&_td:first-child]:pl-6 [&_th:last-child]:pr-6 [&_td:last-child]:pr-6"
    >
      <slot />
    </table>
  </div>
</template>
