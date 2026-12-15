<script setup>
import { computed, provide, toRef } from 'vue'

const props = defineProps({
  vertical: {
    type: Boolean,
    default: false
  },
  wrap: {
    type: Boolean,
    default: false
  }
})

const horizontalClasses = computed(() =>
  props.wrap
    ? 'items-stretch flex-wrap max-w-full w-full'
    : 'items-end overflow-x-auto overflow-y-hidden flex-nowrap max-w-full w-full'
)

provide('tabsVertical', toRef(props, 'vertical'))
</script>
<template>
  <div
    :class="vertical ? 'flex-col items-stretch gap-xxs' : horizontalClasses"
    :aria-orientation="vertical ? 'vertical' : 'horizontal'"
    class="flex"
    role="tablist"
  >
    <slot />
  </div>
</template>
