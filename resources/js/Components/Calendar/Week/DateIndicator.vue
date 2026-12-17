<script setup>
import { computed } from 'vue'
import { endOfWeek, format, startOfWeek } from 'date-fns'

const props = defineProps({
  selectedDate: {
    type: Date,
    required: true
  },
  weekStartsOn: {
    required: false,
    type: Number,
    default: 0
  }
})

const label = computed(() => {
  const start = startOfWeek(props.selectedDate, {
    weekStartsOn: props.weekStartsOn
  })

  const end = endOfWeek(props.selectedDate, {
    weekStartsOn: props.weekStartsOn
  })

  return `${format(start, 'MMM do')} - ${format(end, 'MMM do')}`
})
</script>
<template>
  <div class="text-fg-neutral-primary font-medium text-sm">{{ label }}</div>
</template>
