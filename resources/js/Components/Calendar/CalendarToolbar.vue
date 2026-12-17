<script setup>
import { inject } from 'vue'
import PostsFilter from '@/Components/Post/PostsFilter.vue'
import CalendarSwitchType from '@/Components/Calendar/CalendarSwitchType.vue'

const calendarFilter = inject('calendarFilter')
</script>
<template>
  <div class="flex-1 md:flex-none min-w-0 flex items-center justify-between gap-m">
    <CalendarSwitchType />
    <PostsFilter v-model="calendarFilter" />
  </div>
</template>
