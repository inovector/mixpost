<script setup>
import ExclamationIcon from '@/Icons/Exclamation.vue'

defineProps({
  table: {
    type: Boolean,
    default: false
  },
  withPadding: {
    type: Boolean,
    default: false
  }
})
</script>
<template>
  <div class="flex items-center" :class="{ 'p-m': table, 'py-m px-m': withPadding }">
    <div
      class="w-8 h-8 bg-container-accent text-fg-accent rounded-full flex items-center justify-center mr-xs"
    >
      <ExclamationIcon />
    </div>
    <div>
      <template v-if="$slots.default">
        <slot />
      </template>
      <template v-if="!$slots.default">There are no results.</template>
    </div>
  </div>
</template>
