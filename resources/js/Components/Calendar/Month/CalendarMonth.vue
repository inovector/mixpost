<script setup>
import { computed, inject, ref } from 'vue'
import {
  eachDayOfInterval,
  endOfMonth,
  endOfWeek,
  format,
  getDate,
  getMonth,
  parseISO,
  startOfMonth,
  startOfWeek
} from 'date-fns'
import { utcToZonedTime } from 'date-fns-tz'
import chunk from 'lodash/chunk'
import useCalendarToday from '@/Composables/useCalendarToday'
import DateIndicator from '@/Components/Calendar/Month/DateIndicator.vue'
import DateSelector from '@/Components/Calendar/Month/DateSelector.vue'
import Weekdays from '@/Components/Calendar/Month/Weekdays.vue'
import MonthDayItem from '@/Components/Calendar/Month/MonthDayItem.vue'

const props = defineProps({
  timeZone: {
    required: false,
    type: String,
    default: 'UTC'
  },
  initialDate: {
    required: false,
    type: [String, Date],
    default: props => {
      return format(utcToZonedTime(new Date().toISOString(), props.timeZone), 'yyyy-MM-dd')
    }
  },
  weekStartsOn: {
    required: false,
    type: Number,
    default: 0
  },
  posts: {
    required: false,
    type: Array,
    default: () => []
  }
})

const emit = defineEmits(['dateSelected'])

const { dragOver, dragLeave, drop } = inject('calendarDragDrop')

const NO_POSTS = []

const selectedDate = ref(
  typeof props.initialDate === 'string' ? parseISO(props.initialDate) : props.initialDate
)

const { today } = useCalendarToday(() => props.timeZone)

const postsByDate = computed(() => {
  const byDate = new Map()

  props.posts.forEach(post => {
    if (!post.scheduled_at?.date) {
      return
    }

    const dayPosts = byDate.get(post.scheduled_at.date)

    if (dayPosts) {
      dayPosts.push(post)

      return
    }

    byDate.set(post.scheduled_at.date, [post])
  })

  return byDate
})

const days = computed(() => {
  const selectedMonth = getMonth(selectedDate.value)

  const interval = {
    start: startOfWeek(startOfMonth(selectedDate.value), { weekStartsOn: props.weekStartsOn }),
    end: endOfWeek(endOfMonth(selectedDate.value), { weekStartsOn: props.weekStartsOn })
  }

  return eachDayOfInterval(interval).map(date => {
    const value = format(date, 'yyyy-MM-dd')

    return {
      date: value,
      dayOfMonth: getDate(date),
      isDisabled: value < today.value,
      isOutside: getMonth(date) !== selectedMonth,
      posts: postsByDate.value.get(value) || NO_POSTS
    }
  })
})

const weeks = computed(() => chunk(days.value, 7))

const selectDate = value => {
  selectedDate.value = value

  emit('dateSelected', value)
}
</script>
<template>
  <div class="flex-1 min-h-0 flex flex-col bg-canvas">
    <!-- Below md the date controls and the toolbar get a row each; one row cannot hold both. -->
    <div
      class="shrink-0 px-base flex flex-col md:flex-row md:items-center md:justify-between md:gap-s bg-container-neutral border-b border-border inset-shadow-highlight"
    >
      <div class="h-nav min-w-0 flex items-center gap-xs">
        <DateSelector
          :current-date="today"
          :selected-date="selectedDate"
          @date-selected="selectDate"
        />
        <DateIndicator :selected-date="selectedDate" />
      </div>

      <div
        class="relative h-nav min-w-0 md:shrink-0 flex items-center -mx-base px-base md:mx-0 md:px-0 border-t md:border-t-0 border-border"
      >
        <slot name="header" />
      </div>
    </div>

    <Weekdays class="shrink-0" :week-starts-on="weekStartsOn" />

    <div
      class="flex-1 min-h-0 flex flex-col overflow-y-auto border-t border-t-border"
      scroll-region
      @dragover="dragOver"
      @dragleave="dragLeave"
      @drop="drop"
    >
      <div v-for="week in weeks" :key="week[0].date" class="flex-1 min-h-[100px] grid grid-cols-7">
        <MonthDayItem
          v-for="day in week"
          :key="day.date"
          :day="day"
          :is-today="day.date === today"
          :time-zone="timeZone"
        />
      </div>
    </div>
  </div>
</template>
