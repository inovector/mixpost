<script setup>
import { computed } from 'vue'
import PureButton from '@/Components/Button/PureButton.vue'
import InformationCircleIcon from '@/Icons/InformationCircle.vue'

const sizes = {
  xs: 'w-3 h-3',
  s: 'w-4 h-4',
  m: 'w-5 h-5'
}

const props = defineProps({
  text: {
    type: String,
    required: true
  },
  placement: {
    type: String,
    default: 'bottom'
  },
  size: {
    type: String,
    default: 's'
  }
})

const sizeClass = computed(() => sizes[props.size])
</script>

<template>
  <PureButton v-tooltip="{ content: text, placement }" :aria-label="text" class="shrink-0">
    <template #icon>
      <InformationCircleIcon :class="sizeClass" />
    </template>
  </PureButton>
</template>
