<script setup>
import CalendarIcon from '@/Icons/CalendarMini.vue'
</script>
<template>
  <p class="font-semibold">Tuesday, 6:00 PM</p>

  <div class="mt-xxs flex items-center gap-xs">
    <span class="flex shrink-0 gap-0.5">
      <span
        v-for="step in 4"
        :key="step"
        :class="step <= 3 ? 'bg-engagement-3' : 'bg-container-neutral-strong'"
        class="h-2.5 w-1.5"
      />
    </span>

    <span class="truncate text-xs text-fg-neutral-secondary">Very good · Tomorrow</span>
  </div>

  <div class="mt-s flex flex-wrap gap-xxs">
    <span
      v-for="slot in ['Thu 9:00 AM', 'Sat 11:30 AM']"
      :key="slot"
      class="inline-flex items-center gap-xxs rounded-default bg-container-neutral-strong px-xs py-xxs text-xs"
    >
      <CalendarIcon class="size-3.5 shrink-0" />
      {{ slot }}
    </span>
  </div>
</template>
