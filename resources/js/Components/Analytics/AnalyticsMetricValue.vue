<script setup>
import { formatNumber } from '@/helpers'
import AnalyticsMetricChange from '@/Components/Analytics/AnalyticsMetricChange.vue'

defineProps({
  value: {
    type: [Number, String],
    default: 0
  },
  change: {
    type: Number,
    default: null
  },
  size: {
    type: String,
    default: null
  },
  invertChange: {
    type: Boolean,
    default: false
  },
  minified: {
    type: Boolean,
    default: false
  },
  formatted: {
    type: Boolean,
    default: false
  }
})
</script>
<template>
  <div class="flex space-x-xs items-end">
    <div
      class="font-bold text-primary-500"
      :class="{
        'text-4xl': size === 'hero',
        'text-3xl': size === 'primary',
        'text-lg': minified,
        'text-2xl': !size && !minified
      }"
    >
      {{ formatted ? value : formatNumber(value) }}
    </div>
    <AnalyticsMetricChange :change="change" :invert-change="invertChange" />
  </div>
</template>
