<script setup>
import { computed } from 'vue'
import StatusDot from '@/Components/DataDisplay/StatusDot.vue'

const props = defineProps({
  value: {
    type: String,
    required: true
  },
  showName: {
    type: Boolean,
    required: false,
    default: true
  }
})

const variant = computed(() => {
  return (
    {
      DRAFT: 'neutral',
      PUBLISHED: 'success',
      PUBLISHING: 'progress',
      SCHEDULED: 'info',
      FAILED: 'error'
    }[props.value] || 'neutral'
  )
})

const label = computed(() => {
  return (
    {
      DRAFT: 'Draft',
      PUBLISHED: 'Published',
      PUBLISHING: 'Publishing',
      SCHEDULED: 'Scheduled',
      FAILED: 'Failed'
    }[props.value] || ''
  )
})
</script>
<template>
  <div class="flex items-center">
    <StatusDot v-tooltip="showName ? '' : label" :variant="variant" />
    <div v-if="showName" class="text-sm font-medium ml-xs">{{ label }}</div>
  </div>
</template>
