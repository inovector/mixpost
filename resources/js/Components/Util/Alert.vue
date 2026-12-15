<script setup>
import { ref, computed } from 'vue'
import CheckIcon from '@/Icons/Check.vue'
import ExclamationIcon from '@/Icons/Exclamation.vue'
import InformationCircleIcon from '@/Icons/InformationCircle.vue'
import XIcon from '@/Icons/XMarkMini.vue'

const emit = defineEmits(['close'])

const props = defineProps({
  variant: {
    type: String,
    default: 'info'
  },
  closeable: {
    type: Boolean,
    default: true
  }
})

const show = ref(true)

const close = () => {
  show.value = false
  emit('close')
}

const variantIcon = computed(() => {
  return {
    success: CheckIcon,
    warning: ExclamationIcon,
    error: ExclamationIcon,
    neutral: InformationCircleIcon,
    info: InformationCircleIcon
  }[props.variant]
})

const variantClasses = computed(() => {
  return {
    info: {
      container: 'bg-container-info text-fg-info',
      icon: 'text-fg-info'
    },
    success: {
      container: 'bg-container-success text-fg-success',
      icon: 'text-fg-success'
    },
    warning: {
      container: 'bg-container-warning text-fg-warning',
      icon: 'text-fg-warning'
    },
    error: {
      container: 'bg-container-error text-fg-error',
      icon: 'text-fg-error'
    },
    neutral: {
      container: 'bg-container-neutral-strong text-fg-neutral-primary',
      icon: 'text-fg-neutral-secondary'
    }
  }[props.variant]
})
</script>
<template>
  <div
    v-if="show"
    :class="variantClasses.container"
    class="flex items-start gap-s rounded-default px-m py-s"
  >
    <component :is="variantIcon" :class="variantClasses.icon" class="shrink-0 !h-5 !w-5" />

    <div class="flex-1 text-xs font-medium">
      <slot />
    </div>

    <button
      v-if="closeable"
      aria-label="Dismiss"
      class="ml-auto shrink-0 rounded-default p-1 text-fg-neutral-secondary hover:text-fg-neutral-primary transition-colors"
      @click="close"
    >
      <XIcon class="h-4! w-4!" />
    </button>
  </div>
</template>
