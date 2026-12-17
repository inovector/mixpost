<script setup>
import Panel from '@/Components/Surface/Panel.vue'
import AnalyticsMetricValue from '@/Components/Analytics/AnalyticsMetricValue.vue'

defineProps({
  label: {
    type: String,
    required: true
  },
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
  tooltip: {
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
  <Panel :minified="minified">
    <template #title>
      <span v-if="tooltip" v-tooltip="tooltip" class="cursor-default">
        {{ label }}
      </span>
      <template v-else>{{ label }}</template>
    </template>
    <AnalyticsMetricValue
      :value="value"
      :change="change"
      :size="size"
      :invert-change="invertChange"
      :minified="minified"
      :formatted="formatted"
    />
    <div v-if="$slots.default" class="mt-s">
      <slot />
    </div>
  </Panel>
</template>
