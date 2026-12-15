<script setup>
defineProps({
  hoverable: {
    type: Boolean,
    default: false
  }
})
</script>
<template>
  <tr
    :class="{
      'bg-surface hover:bg-container-neutral transition-colors ease-in-out duration-200': hoverable
    }"
  >
    <slot />
  </tr>
</template>
