<script setup>
import { computed } from 'vue'

const props = defineProps({
  size: {
    type: String,
    default: 'md'
  },
  color: {
    type: String,
    default: 'text-primary-500'
  },
  opacity: {
    type: Number,
    default: 100
  },
  rounded: {
    type: Boolean,
    default: false
  }
})

const dotSize = 4

const trackPoints = [
  [12, 5],
  [5, 5],
  [5, 12],
  [5, 19],
  [12, 19],
  [19, 19],
  [19, 12],
  [19, 5]
]

const dots = trackPoints.map(([centerX, centerY], index) => ({
  x: centerX - dotSize / 2,
  y: centerY - dotSize / 2,
  delay: `${index * -100}ms`
}))

const sizeClass = computed(() => {
  return {
    sm: 'h-4 w-4',
    md: 'h-6 w-6',
    lg: 'h-8 w-8',
    xl: 'h-10 w-10'
  }[props.size]
})

const opacityClass = computed(() => {
  return {
    0: '',
    100: 'bg-surface',
    75: 'bg-surface/75',
    50: 'bg-surface/50'
  }[props.opacity]
})
</script>
<template>
  <div
    :class="[opacityClass, { 'rounded-default': rounded }]"
    class="absolute flex justify-center items-center left-0 top-0 w-full h-full transition-opacity ease-in-out duration-200 z-10"
  >
    <svg
      :class="[sizeClass, color, { '-ml-1 mr-s': $slots.default }]"
      xmlns="http://www.w3.org/2000/svg"
      fill="currentColor"
      viewBox="0 0 24 24"
    >
      <rect
        v-for="(dot, index) in dots"
        :key="index"
        :x="dot.x"
        :y="dot.y"
        :style="{ animationDelay: dot.delay }"
        class="Preloader-dot"
        :width="dotSize"
        :height="dotSize"
      />
    </svg>
    <slot />
  </div>
</template>
<style scoped>
.Preloader-dot {
  animation: preloader-blink 0.8s steps(8, end) infinite;
}

@keyframes preloader-blink {
  0% {
    opacity: 1;
  }

  40%,
  100% {
    opacity: 0.15;
  }
}
</style>
