<script setup>
import { addDays, format, getHours, getMinutes, parseISO, startOfWeek } from 'date-fns'
import { utcToZonedTime } from 'date-fns-tz'
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import range from 'lodash/range'
import throttle from 'lodash/throttle'
import { convertTime24to12 } from '@/helpers'
import useCalendarToday from '@/Composables/useCalendarToday'
import DateIndicator from '@/Components/Calendar/Week/DateIndicator.vue'
import DateSelector from '@/Components/Calendar/Week/DateSelector.vue'
import Weekdays from '@/Components/Calendar/Week/Weekdays.vue'
import WeekDayTimeItem from '@/Components/Calendar/Week/WeekDayTimeItem.vue'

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
  timeFormat: {
    required: false,
    type: Number,
    default: 12
  },
  posts: {
    required: false,
    type: Array,
    default: () => []
  }
})

const emit = defineEmits(['dateSelected'])

const { dragOver, dragLeave, drop } = inject('calendarDragDrop')

const FALLBACK_SCROLL_TIME = '08:00'

// One row of context above the row we scroll to, so it does not sit flush under the weekday header.
const SCROLL_CONTEXT_OFFSET = 50

const NO_POSTS = []

const selectedDate = ref(
  typeof props.initialDate === 'string' ? parseISO(props.initialDate) : props.initialDate
)

const { now, today } = useCalendarToday(() => props.timeZone)

const start = computed(() => {
  return startOfWeek(selectedDate.value, {
    weekStartsOn: props.weekStartsOn
  })
})

const weekDays = computed(() => {
  return range(7).map(item => {
    const date = item === 0 ? start.value : addDays(start.value, item)

    return format(date, 'yyyy-MM-dd')
  })
})

const dayTimes = computed(() => {
  const times = []

  for (let hour = 0; hour < 24; hour++) {
    const value = `${hour}:00`.padStart(5, '0')

    times.push({
      12: convertTime24to12(value, 'h aaa'),
      24: value
    })
  }

  return times
})

const slotTimeOf = post => `${post.scheduled_at.time.slice(0, 2)}:00`

const postsBySlot = computed(() => {
  const slots = new Map()

  props.posts.forEach(post => {
    if (!post.scheduled_at?.date || !post.scheduled_at?.time) {
      return
    }

    const key = `${post.scheduled_at.date} ${slotTimeOf(post)}`
    const slot = slots.get(key)

    if (slot) {
      slot.push(post)

      return
    }

    slots.set(key, [post])
  })

  return slots
})

const getPosts = (date, time) => postsBySlot.value.get(`${date} ${time}`) || NO_POSTS

const nowMarker = computed(() => {
  if (!weekDays.value.includes(today.value)) {
    return null
  }

  return {
    date: today.value,
    time: `${getHours(now.value)}:00`.padStart(5, '0'),
    offset: `${(getMinutes(now.value) / 60) * 100}%`
  }
})

const isNowSlot = (date, time) => {
  return nowMarker.value !== null && nowMarker.value.date === date && nowMarker.value.time === time
}

const initialScrollTime = computed(() => {
  if (nowMarker.value) {
    return nowMarker.value.time
  }

  const weekPostTimes = props.posts
    .filter(post => weekDays.value.includes(post.scheduled_at.date))
    .map(slotTimeOf)

  if (!weekPostTimes.length) {
    return FALLBACK_SCROLL_TIME
  }

  return weekPostTimes.sort()[0]
})

const scrollArea = ref(null)
const weekdays = ref(null)

const scrollToTime = time => {
  const area = scrollArea.value

  if (!area) {
    return
  }

  const target = area.querySelector(`[data-time="${time}"]`)

  if (!target) {
    return
  }

  const headerHeight = weekdays.value?.$el?.offsetHeight ?? 0

  area.scrollTop = Math.max(0, target.offsetTop - headerHeight - SCROLL_CONTEXT_OFFSET)
}

// On a phone the week is wider than the screen, so the open week starts at today's column, with
// the frozen time column left in view. Any other week starts at its first day.
const scrollToToday = () => {
  const area = scrollArea.value

  if (!area) {
    return
  }

  const column = weekDays.value.includes(today.value)
    ? area.querySelector(`[data-drop-date="${today.value}"]`)
    : null

  if (!column) {
    area.scrollLeft = 0
    return
  }

  const timeColumnWidth = area.querySelector('[data-time]')?.offsetWidth ?? 0

  area.scrollLeft = Math.max(0, column.offsetLeft - timeColumnWidth)
}

watch(weekDays, async () => {
  await nextTick()

  scrollToToday()
})

const selectDate = value => {
  selectedDate.value = value

  emit('dateSelected', value)
}

const scrolled = ref(false)

const onScroll = throttle($event => {
  scrolled.value = $event.target.scrollTop > 0
}, 100)

// Mounting can come before the grid has its layout, and a scroll set then is lost. The first
// moment the area can scroll is the one to open it at.
let layoutObserver = null

onMounted(() => {
  layoutObserver = new ResizeObserver(() => {
    const area = scrollArea.value

    if (!area || area.scrollHeight <= area.clientHeight) {
      return
    }

    layoutObserver.disconnect()

    // Coming back from a post, Inertia has already put the area where it was left.
    if (area.scrollTop > 0 || area.scrollLeft > 0) {
      return
    }

    scrollToTime(initialScrollTime.value)
    scrollToToday()
  })

  layoutObserver.observe(scrollArea.value)
})

onBeforeUnmount(() => layoutObserver?.disconnect())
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
        <DateIndicator
          :selected-date="selectedDate"
          :week-starts-on="weekStartsOn"
          @date-selected="selectDate"
        />
      </div>

      <div
        class="relative h-nav min-w-0 md:shrink-0 flex items-center -mx-base px-base md:mx-0 md:px-0 border-t md:border-t-0 border-border"
      >
        <slot name="header" />
      </div>
    </div>

    <div
      ref="scrollArea"
      class="relative flex-1 min-h-0 flex flex-col overflow-auto"
      scroll-region
      @scroll="onScroll"
    >
      <Weekdays
        ref="weekdays"
        class="shrink-0"
        :time-zone="timeZone"
        :week-starts-on="weekStartsOn"
        :selected-date="selectedDate"
        :scrolled="scrolled"
      />

      <div
        class="grow w-full min-w-(--min-width-week-time-sm) md:min-w-0 grid grid-cols-week-time-sm md:grid-cols-week-time"
        @dragover="dragOver"
        @dragleave="dragLeave"
        @drop="drop"
      >
        <template v-for="time in dayTimes" :key="time[24]">
          <div
            :data-time="time[24]"
            class="sticky left-0 z-20 border-t border-border bg-canvas text-center text-fg-neutral-secondary text-sm font-medium"
          >
            {{ time[timeFormat] }}
          </div>

          <div
            v-for="weekday in weekDays"
            :key="weekday"
            :data-drop-date="weekday"
            :data-drop-time="time[24]"
            class="relative grid grid-cols-1 border-l border-t border-border text-center bg-canvas"
          >
            <WeekDayTimeItem
              :date-slot="weekday"
              :time-slot="time[24]"
              :time-zone="timeZone"
              :time-format="timeFormat"
              :posts="getPosts(weekday, time[24])"
            />

            <div
              v-if="isNowSlot(weekday, time[24])"
              :style="{ top: nowMarker.offset }"
              class="pointer-events-none absolute inset-x-0 z-10 flex items-center"
            >
              <span class="shrink-0 -ml-1 w-2 h-2 rounded-full bg-marker-now" />
              <span class="grow h-px bg-marker-now" />
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>
