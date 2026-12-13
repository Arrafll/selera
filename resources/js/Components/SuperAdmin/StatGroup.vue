<template>
  <!-- One panel split into columns. The 1px gap over bg-line draws the dividers. -->
  <dl class="grid gap-px bg-line rounded-2xl shadow-card overflow-hidden sm:grid-cols-2 xl:grid-cols-4">
    <slot />
  </dl>
</template>
