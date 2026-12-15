<script setup>
import { inject } from 'vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import ChevronDownIcon from '@/Icons/ChevronDownMini.vue'
import CalendarIcon from '@/Icons/CalendarMini.vue'

const calendarType = inject('calendarType')

const select = type => {
  calendarType.value = type
}
</script>
<template>
  <Dropdown placement="bottom">
    <template #trigger>
      <TertiaryButton size="sm">
        <span class="inline-block mr-xs">{{ calendarType === 'month' ? 'Month' : 'Week' }}</span>
        <ChevronDownIcon />
      </TertiaryButton>
    </template>

    <template #content>
      <DropdownItem as="button" @click="select('month')">
        <template #icon>
          <CalendarIcon />
        </template>

        Month
      </DropdownItem>

      <DropdownItem as="button" @click="select('week')">
        <template #icon>
          <CalendarIcon />
        </template>

        Week
      </DropdownItem>
    </template>
  </Dropdown>
</template>
