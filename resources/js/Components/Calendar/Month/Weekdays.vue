<script setup>
import { computed } from 'vue'
import clone from 'lodash/clone'
import { WEEKDAYS } from '../constants'

const props = defineProps({
  weekStartsOn: {
    required: false,
    type: Number,
    default: 0
  }
})

const items = computed(() => {
  const days = clone(WEEKDAYS)

  return days.splice(props.weekStartsOn ? 0 : 6).concat(days)
})
</script>
<template>
  <div class="grid grid-cols-7">
    <div
      v-for="(item, index) in items"
      :key="index"
      class="p-s border-r last:border-r-0 border-border text-center text-fg-neutral-secondary font-medium uppercase text-sm"
    >
      <span class="hidden sm:block">{{ item.name }}</span>
      <span class="block sm:hidden">{{ item.name_short }}</span>
    </div>
  </div>
</template>
