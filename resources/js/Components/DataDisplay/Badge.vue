<script setup>
import { computed } from 'vue'

const props = defineProps({
  variant: {
    type: String,
    default: 'neutral'
  },
  size: {
    type: String,
    default: 'md'
  }
})

const sizes = {
  sm: 'px-xxs text-xs',
  md: 'px-xs text-sm'
}

const variantClasses = computed(() => {
  return {
    neutral: 'bg-container-neutral-strong text-fg-neutral-primary',
    light: 'bg-surface text-fg-neutral-primary',
    dark: 'bg-container-inverted text-fg-inverted',
    info: 'bg-container-info text-fg-info',
    success: 'bg-container-success text-fg-success',
    warning: 'bg-container-warning text-fg-warning',
    error: 'bg-container-error text-fg-error'
  }[props.variant]
})

const sizeClasses = computed(() => sizes[props.size] || sizes.md)
</script>
<template>
  <span
    :class="[variantClasses, sizeClasses]"
    class="inline-flex items-center gap-xs rounded-default"
  >
    <slot />
  </span>
</template>
