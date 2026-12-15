<script setup>
import { computed } from 'vue'

const props = defineProps({
  variant: {
    type: String,
    default: 'neutral'
  }
})

const tones = {
  neutral: 'text-dot-neutral',
  pale: 'text-dot-pale',
  info: 'text-dot-info',
  progress: 'text-dot-progress',
  success: 'text-dot-success',
  warning: 'text-dot-warning',
  returned: 'text-dot-warning',
  error: 'text-dot-error',
  stopped: 'text-dot-neutral',
  approved: 'text-dot-success'
}

const shape = computed(() => (tones[props.variant] ? props.variant : 'neutral'))
</script>
<template>
  <!-- Every status has its own shape as well as its own colour, so it reads without seeing colour
       at all: blue and violet, or green and red, look alike to many people. -->
  <svg
    :class="tones[shape]"
    class="size-3.5 shrink-0"
    viewBox="0 0 16 16"
    fill="none"
    stroke="currentColor"
    stroke-width="1.5"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
  >
    <circle
      v-if="shape === 'neutral'"
      cx="8"
      cy="8"
      r="6.25"
      pathLength="16"
      stroke-dasharray="1.25 0.75"
    />

    <circle v-else-if="shape === 'pale'" cx="8" cy="8" r="6.25" />

    <template v-else-if="shape === 'warning'">
      <circle cx="8" cy="8" r="6.25" />
      <circle cx="8" cy="8" r="2.5" fill="currentColor" stroke="none" />
    </template>

    <!-- Sent back to its author: the arrow points the way it went. -->
    <template v-else-if="shape === 'returned'">
      <circle cx="8" cy="8" r="6.25" />
      <path d="M9.25 5.25 6.5 8l2.75 2.75" />
    </template>

    <!-- Cleared by an approver but not scheduled yet: the published tick, still hollow. -->
    <template v-else-if="shape === 'approved'">
      <circle cx="8" cy="8" r="6.25" />
      <path d="M5.5 8.25 7.25 10l3.25-3.5" />
    </template>

    <!-- Stopped by a person rather than broken, so it stays out of the error's red. -->
    <template v-else-if="shape === 'stopped'">
      <circle cx="8" cy="8" r="6.25" />
      <path d="M3.6 12.4 12.4 3.6" />
    </template>

    <template v-else-if="shape === 'info'">
      <circle cx="8" cy="8" r="6.25" />
      <path d="M8 4.75V8l2.25 1.5" />
    </template>

    <template v-else-if="shape === 'progress'">
      <circle cx="8" cy="8" r="6.25" />
      <path d="M8 3.5a4.5 4.5 0 0 1 0 9z" fill="currentColor" stroke="none" />
    </template>

    <template v-else-if="shape === 'success'">
      <circle cx="8" cy="8" r="7" fill="currentColor" stroke="none" />
      <path d="M5.25 8.25 7 10l3.75-3.75" stroke="white" />
    </template>

    <template v-else>
      <circle cx="8" cy="8" r="7" fill="currentColor" stroke="none" />
      <path d="M8 4.75v3.75" stroke="white" />
      <circle cx="8" cy="11.25" r="0.9" fill="white" stroke="none" />
    </template>
  </svg>
</template>
