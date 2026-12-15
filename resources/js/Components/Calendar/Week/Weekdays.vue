<script setup>
import { computed } from 'vue'
import { addDays, format, getDate, startOfWeek } from 'date-fns'
import clone from 'lodash/clone'
import useCalendarToday from '@/Composables/useCalendarToday'
import { WEEKDAYS } from '../constants'

const props = defineProps({
  timeZone: {
    required: false,
    type: String,
    default: 'UTC'
  },
  weekStartsOn: {
    required: false,
    type: Number,
    default: 0
  },
  selectedDate: {
    type: Date,
    required: true
  },
  scrolled: {
    type: Boolean,
    required: false,
    default: false
  }
})

const start = computed(() => {
  return startOfWeek(props.selectedDate, {
    weekStartsOn: props.weekStartsOn
  })
})

const { today } = useCalendarToday(() => props.timeZone)

const items = computed(() => {
  const days = clone(WEEKDAYS)

  const items = days.splice(props.weekStartsOn ? 0 : 6).concat(days)

  return items.map((item, index) => {
    const date = index === 0 ? start.value : addDays(start.value, index)

    return {
      ...item,
      date: getDate(date),
      isToday: today.value === format(date, 'yyyy-MM-dd')
    }
  })
})
</script>
<template>
  <div
    class="min-w-(--min-width-week-time-sm) md:min-w-0 flex flex-row sticky top-0 bg-canvas z-30"
  >
    <div class="w-full grid grid-cols-week-time-sm md:grid-cols-week-time">
      <div class="sticky left-0 z-10 bg-canvas"></div>
      <div
        v-for="(item, index) in items"
        :key="index"
        :class="{
          'text-fg-neutral-primary': item.isToday,
          'text-fg-neutral-secondary': !item.isToday,
          'border-b-border': scrolled,
          'border-b-white': !scrolled
        }"
        class="p-xs border-b border-l border-border text-center font-medium"
      >
        <div class="text-sm">{{ item.date }}</div>

        <span class="uppercase text-sm">
          <span class="hidden sm:block">{{ item.name }}</span>
          <span class="block sm:hidden">{{ item.name_short }}</span>
        </span>
      </div>
    </div>
  </div>
</template>
