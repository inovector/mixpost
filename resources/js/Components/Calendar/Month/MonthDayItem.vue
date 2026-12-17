<script setup>
import { computed, inject } from 'vue'
import { router } from '@inertiajs/vue3'
import { format, parseISO } from 'date-fns'
import { utcToZonedTime } from 'date-fns-tz'
import CalendarPostItem from '@/Components/Calendar/CalendarPostItem.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'
import PlusIcon from '@/Icons/PlusSolid.vue'

const props = defineProps({
  day: {
    type: Object,
    required: true
  },
  isToday: {
    type: Boolean,
    default: false
  },
  timeZone: {
    required: false,
    type: String,
    default: 'UTC'
  }
})

const { isActiveSlot } = inject('calendarDragDrop')

const isAddable = computed(() => !props.day.isDisabled)

const isDropTarget = computed(() => isActiveSlot(props.day.date))

const isMuted = computed(() => !props.isToday && (props.day.isDisabled || props.day.isOutside))

const label = computed(() => format(parseISO(props.day.date), 'PPP'))

const add = () => {
  if (!isAddable.value) {
    return
  }

  const now = utcToZonedTime(new Date().toISOString(), props.timeZone)

  const scheduleAt = `${props.day.date} ${format(now, 'HH:mm')}`

  router.visit(route('mixpost.posts.create', { schedule_at: scheduleAt }))
}
</script>
<template>
  <div
    :class="[
      day.isOutside ? 'bg-container-neutral' : 'bg-canvas',
      { 'bg-hatched': day.isDisabled }
    ]"
    :data-drop-date="day.date"
    class="relative flex flex-col overflow-hidden border-r border-b border-border group"
  >
    <div
      v-if="isDropTarget"
      class="pointer-events-none absolute inset-0 bg-primary-50 outline-2 -outline-offset-2 outline-primary-500"
    />

    <button
      v-if="isAddable"
      type="button"
      :aria-label="`New post, ${label}`"
      class="absolute inset-0 w-full h-full cursor-pointer focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-500"
      @click="add"
    />

    <div class="pointer-events-none relative shrink-0 mt-xs px-xs flex items-center gap-xs">
      <span
        :class="{
          'bg-primary-500 text-primary-context': isToday,
          'text-fg-neutral-secondary': isMuted,
          'text-fg-neutral-primary': !isToday && !isMuted
        }"
        class="w-7 h-7 inline-flex items-center justify-center rounded-full text-sm"
        >{{ day.dayOfMonth }}</span
      >

      <Badge v-if="day.posts.length > 1" size="sm">{{ day.posts.length }} posts</Badge>
    </div>

    <div
      v-if="isAddable"
      class="pointer-events-none absolute top-0 right-0 mt-xs mr-s text-fg-neutral-secondary group-hover:text-primary-500 opacity-0 group-hover:opacity-100 transition ease-in-out duration-300"
    >
      <PlusIcon />
    </div>

    <div
      v-if="day.posts.length"
      class="relative flex-1 min-h-0 flex flex-col gap-xs overflow-y-auto mixpost-scroll-style p-0.5 md:p-s"
      @click.self="add"
    >
      <CalendarPostItem v-for="post in day.posts" :key="post.id" :item="post" class="shrink-0" />
    </div>
  </div>
</template>
