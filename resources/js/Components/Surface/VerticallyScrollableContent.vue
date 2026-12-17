<script setup>
import { computed } from 'vue'

const props = defineProps({
  maxHeight: {
    type: String,
    default: 'xl'
  }
})

const maxHeightClass = computed(() => {
  return {
    md: 'max-h-64',
    lg: 'max-h-72',
    xl: 'max-h-96'
  }[props.maxHeight]
})
</script>
<template>
  <!-- A scrolling axis turns the other one into `auto` as well, so a long name a pixel past the
       edge would bring up a sideways scrollbar; this box only ever scrolls down. -->
  <div :class="maxHeightClass" class="overflow-y-auto overflow-x-hidden">
    <slot />
  </div>
</template>
