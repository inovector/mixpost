<script setup>
defineProps({
  value: {
    type: [String, Number],
    default: null
  },
  // Wraps a checkbox, radio or switch together with its caption. The gap between two siblings
  // belongs to neither, so clicks there do nothing; wrapping makes the control, the gap and the
  // text one hit area. The caption is a value rather than a field title, so it stays at normal
  // weight — one step below the group title above it.
  wrapsControl: {
    type: Boolean,
    default: false
  }
})
</script>

<template>
  <label
    v-if="wrapsControl"
    class="flex items-center gap-xs text-sm text-fg-neutral-primary cursor-pointer"
  >
    <span v-if="value">{{ value }}</span>
    <slot v-else />
  </label>

  <label v-else class="block text-sm font-medium text-fg-neutral-primary">
    <span v-if="value">{{ value }}</span>
    <span v-else><slot /></span>
  </label>
</template>
