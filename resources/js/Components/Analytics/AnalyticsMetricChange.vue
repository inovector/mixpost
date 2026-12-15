<script setup>
import { computed } from 'vue'
import ArrowTrendingUp from '@/Icons/ArrowTrendingUp.vue'
import ArrowTrendingDown from '@/Icons/ArrowTrendingDown.vue'

const props = defineProps({
  change: {
    type: Number,
    default: null
  },
  invertChange: {
    type: Boolean,
    default: false
  }
})

const formatted = computed(() => {
  if (props.change === null || props.change === undefined) return null
  const prefix = props.change > 0 ? '+' : ''
  return `${prefix}${props.change}%`
})

const isPositive = computed(() => (props.invertChange ? props.change <= 0 : props.change >= 0))
</script>
<template>
  <div
    v-if="formatted"
    v-tooltip="'vs previous period'"
    class="flex items-center gap-px cursor-default text-sm"
    :class="isPositive ? 'text-fg-success' : 'text-fg-error'"
  >
    <ArrowTrendingUp v-if="change >= 0" class="size-5!" />
    <ArrowTrendingDown v-else class="size-5!" />
    {{ formatted }}
  </div>
</template>
