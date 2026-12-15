<script setup>
import { startOfMonth, addMonths, parseISO, subMonths } from 'date-fns'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import ChevronRightIcon from '@/Icons/ChevronRightMini.vue'
import ChevronLeftIcon from '@/Icons/ChevronLeftMini.vue'

const props = defineProps({
  currentDate: {
    type: [String, Date],
    required: true
  },
  selectedDate: {
    type: Date,
    required: true
  }
})

const emit = defineEmits(['dateSelected'])

const selectPrevious = () => {
  const newSelectedDate = startOfMonth(subMonths(props.selectedDate, 1))
  emit('dateSelected', newSelectedDate)
}

const selectCurrent = () => {
  const newSelectedDate =
    typeof props.currentDate === 'string' ? parseISO(props.currentDate) : props.currentDate
  emit('dateSelected', newSelectedDate)
}

const selectNext = () => {
  const newSelectedDate = startOfMonth(addMonths(props.selectedDate, 1))
  emit('dateSelected', newSelectedDate)
}
</script>
<template>
  <div class="flex items-center">
    <TertiaryButton size="sm" class="mr-xs" @click="selectCurrent">
      Today</TertiaryButton
    >

    <div class="flex items-center">
      <PureButton aria-label="Previous" class="mr-xs" @click="selectPrevious">
        <ChevronLeftIcon />
      </PureButton>
      <PureButton aria-label="Next" @click="selectNext">
        <ChevronRightIcon />
      </PureButton>
    </div>
  </div>
</template>
