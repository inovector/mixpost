<script setup>
import { computed, inject } from 'vue'
import { router } from '@inertiajs/vue3'
import { isDateTimePast } from '@/helpers'
import { addMinutes, format, getHours, parseISO } from 'date-fns'
import { utcToZonedTime } from 'date-fns-tz'
import CalendarPostItem from '@/Components/Calendar/CalendarPostItem.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'
import PlusIcon from '@/Icons/PlusSolid.vue'

const props = defineProps({
  dateSlot: {
    type: String,
    required: true
  },
  timeSlot: {
    type: String,
    required: true
  },
  timeZone: {
    required: false,
    type: String,
    default: 'UTC'
  },
  timeFormat: {
    required: false,
    type: Number,
    default: 12
  },
  posts: {
    type: Array,
    required: true
  }
})

const { activeSlot, isActiveSlot } = inject('calendarDragDrop')

const slotDateTime = computed(() => parseISO(`${props.dateSlot} ${props.timeSlot}`))

const isDisabled = computed(() => {
  return isDateTimePast(addMinutes(slotDateTime.value, 59), props.timeZone)
})

const isDropTarget = computed(() => isActiveSlot(props.dateSlot, props.timeSlot))

// The row stands for a whole hour, but a drop lands on the quarter under the pointer. Snapping to a
// time the slot never names would be a guess the user only discovers once the post has moved.
const dropLabel = computed(() => {
  if (!isDropTarget.value) {
    return ''
  }

  return format(
    parseISO(`${props.dateSlot} ${activeSlot.value.time}`),
    props.timeFormat === 12 ? 'h:mm aaa' : 'H:mm'
  )
})

const label = computed(() => {
  return format(slotDateTime.value, props.timeFormat === 12 ? 'h:mm aaa' : 'H:mm')
})

const add = () => {
  let scheduleAt = `${props.dateSlot} ${props.timeSlot}`

  const now = utcToZonedTime(new Date().toISOString(), props.timeZone)

  const today = format(now, 'yyyy-MM-dd')

  if (`${today} ${getHours(now)}:00` === scheduleAt) {
    scheduleAt = format(now, 'yyyy-MM-dd H:mm')
  }

  router.visit(route('mixpost.posts.create', { schedule_at: scheduleAt }))
}
</script>
<template>
  <div :class="{ 'bg-hatched': isDisabled }" class="relative min-h-[50px] group">
    <div
      v-if="isDropTarget"
      class="pointer-events-none absolute inset-0 flex items-start justify-end bg-primary-50 outline-2 -outline-offset-2 outline-primary-500"
    >
      <span class="mt-xs me-s text-sm text-primary-500">{{ dropLabel }}</span>
    </div>

    <button
      v-if="!isDisabled"
      type="button"
      :aria-label="`New post, ${label}`"
      class="absolute inset-0 w-full h-full cursor-pointer focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-500"
      @click="add"
    />

    <Badge
      v-if="posts.length > 1"
      class="pointer-events-none absolute top-0 left-0 mt-xs ml-s z-10 text-xs"
    >
      {{ posts.length }} posts
    </Badge>

    <div
      v-if="!isDisabled"
      class="pointer-events-none absolute mt-xs right-0 mr-s z-10 flex items-center text-fg-neutral-secondary opacity-0 group-hover:opacity-100 group-hover:text-primary-500 transition ease-in-out duration-300"
    >
      <span class="mr-xs text-sm">{{ label }}</span>
      <PlusIcon />
    </div>

    <div
      v-if="posts.length"
      :class="{ 'mt-base': !isDisabled }"
      class="pointer-events-none relative flex flex-col gap-xs p-0.5 md:p-s"
    >
      <CalendarPostItem
        v-for="post in posts"
        :key="post.id"
        :item="post"
        class="pointer-events-auto"
      />
    </div>
  </div>
</template>
