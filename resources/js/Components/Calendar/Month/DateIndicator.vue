<script setup>
import { computed } from 'vue'
import { format } from 'date-fns'

const props = defineProps({
  selectedDate: {
    type: Date,
    required: true
  }
})

const label = computed(() => {
  return format(props.selectedDate, 'MMMM yyyy')
})
</script>
<template>
  <div class="text-fg-neutral-primary font-medium text-sm">{{ label }}</div>
</template>
