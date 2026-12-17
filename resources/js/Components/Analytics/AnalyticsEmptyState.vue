<script setup>
import ChartBar from '@/Icons/ChartBar.vue'

defineProps({
  message: {
    type: String,
    default: ''
  },
  // Matches the height of a single-row panel instead of a chart's.
  compact: {
    type: Boolean,
    default: false
  }
})
</script>
<template>
  <div
    v-if="compact"
    class="flex items-center justify-center gap-xs min-h-12 text-fg-neutral-secondary"
  >
    <ChartBar class="size-6 shrink-0" />
    <p class="text-sm">{{ message || 'No data available for the selected period' }}</p>
  </div>
  <div v-else class="flex flex-col items-center justify-center py-xl text-fg-neutral-secondary">
    <ChartBar class="size-8 mb-s" />
    <p class="text-sm">{{ message || 'No data available for the selected period' }}</p>
  </div>
</template>
