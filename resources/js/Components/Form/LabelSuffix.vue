<script setup>
defineProps({
  danger: {
    type: Boolean,
    default: false
  }
})
</script>
<template>
  <span
    :class="{ 'text-fg-error': danger, 'text-fg-neutral-secondary': !danger }"
    class="font-normal"
  >
    <slot />
  </span>
</template>
