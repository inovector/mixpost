<script setup>
import { computed } from 'vue'
import Panel from '@/Components/Surface/Panel.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'

const props = defineProps({
  consistency: {
    type: Object,
    required: true
  }
})

// Five steps is enough to read a rhythm at a glance; more shades only look busier.
const LEVELS = [
  'bg-container-neutral',
  'bg-engagement-1',
  'bg-engagement-2',
  'bg-engagement-3',
  'bg-engagement-4'
]

const LEGEND = [
  'No contributions.',
  'Low contributions.',
  'Medium-low contributions.',
  'Medium-high contributions.',
  'High contributions.'
]

const maxCount = computed(() =>
  props.consistency.weeks.reduce(
    (max, week) => week.days.reduce((weekMax, day) => Math.max(weekMax, day ? day.count : 0), max),
    1
  )
)

const levelClass = count => {
  if (!count) {
    return LEVELS[0]
  }

  const share = count / maxCount.value

  if (share > 0.75) {
    return LEVELS[4]
  }

  if (share > 0.5) {
    return LEVELS[3]
  }

  if (share > 0.25) {
    return LEVELS[2]
  }

  return LEVELS[1]
}

const dayTooltip = day => {
  if (!day.count) {
    return `${day.label} · No posts`
  }

  return `${day.label} · ${day.count === 1 ? '1 post' : `${day.count} posts`}`
}

const streak = computed(() => {
  const count = props.consistency.current_streak

  return count === 1 ? '1 day streak' : `${count} day streak`
})
</script>
<template>
  <Panel fill>
    <template #title>Consistency</template>

    <template #description>
      {{ consistency.active_days }} of the last {{ consistency.total_days }} days had a post.
    </template>

    <template v-if="consistency.current_streak" #action>
      <Badge variant="success">{{ streak }}</Badge>
    </template>

    <div class="overflow-x-auto">
      <div class="min-w-(--container-lg) flex gap-xs">
        <div class="shrink-0 flex flex-col gap-0.75 text-xs text-fg-neutral-secondary">
          <div class="h-4" />

          <div
            v-for="(weekday, index) in consistency.weekdays"
            :key="index"
            class="grow basis-0 min-h-0 flex items-center leading-none"
          >
            <span v-if="index % 2">{{ weekday }}</span>
          </div>
        </div>

        <div class="grow min-w-0 flex flex-col gap-0.75">
          <div class="h-4 flex gap-0.75 text-xs text-fg-neutral-secondary">
            <div
              v-for="(week, index) in consistency.weeks"
              :key="index"
              class="grow basis-0 min-w-0 relative"
            >
              <span v-if="week.month" class="absolute bottom-0 start-0 leading-none">
                {{ week.month }}
              </span>
            </div>
          </div>

          <div class="flex gap-0.75">
            <div
              v-for="(week, weekIndex) in consistency.weeks"
              :key="weekIndex"
              class="grow basis-0 min-w-0 flex flex-col gap-0.75"
            >
              <template v-for="(day, dayIndex) in week.days" :key="dayIndex">
                <span
                  v-if="day"
                  v-tooltip="dayTooltip(day)"
                  :class="levelClass(day.count)"
                  class="shrink-0 aspect-square rounded-square"
                />
                <span v-else class="shrink-0 aspect-square" />
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-s flex items-center justify-end gap-xxs text-xs text-fg-neutral-secondary">
      <span>Less</span>

      <span
        v-for="(label, index) in LEGEND"
        :key="index"
        v-tooltip="label"
        :class="LEVELS[index]"
        class="size-2.5 rounded-square"
      />

      <span>More</span>
    </div>
  </Panel>
</template>
