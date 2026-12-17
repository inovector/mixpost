<script setup>
import { computed } from 'vue'
import CheckIcon from '@/Icons/Check.vue'
import ExclamationIcon from '@/Icons/Exclamation.vue'
import InformationCircleIcon from '@/Icons/InformationCircle.vue'

const props = defineProps({
  variant: {
    type: String,
    default: 'info'
  }
})

const variantIcon = computed(() => {
  return {
    success: CheckIcon,
    warning: ExclamationIcon,
    error: ExclamationIcon,
    info: InformationCircleIcon
  }[props.variant]
})

const variantColorClasses = computed(() => {
  return {
    info: 'text-fg-info',
    success: 'text-fg-success',
    warning: 'text-fg-warning',
    error: 'text-fg-error'
  }[props.variant]
})
</script>
<template>
  <div :class="variantColorClasses" class="flex items-start gap-xs text-xs font-medium">
    <component :is="variantIcon" class="shrink-0" />
    <div>
      <slot />
    </div>
  </div>
</template>
