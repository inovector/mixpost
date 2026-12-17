<script setup>
defineProps({
  type: {
    type: String,
    default: 'button'
  },
  hiddenTextOnSmallScreen: {
    type: Boolean,
    default: false
  }
})
</script>
<template>
  <button
    :type="type"
    class="relative inline-flex items-center justify-center min-w-6 min-h-6 rounded-default focus:outline-hidden focus-visible:shadow-focus text-fg-danger hover:text-fg-danger-hover disabled:cursor-not-allowed transition-colors ease-in-out duration-200"
  >
    <span
      v-if="$slots.icon"
      class="inline-flex"
      :class="{
        'sm:mr-xs': $slots.default,
        'mr-0 sm:mr-xs': hiddenTextOnSmallScreen,
        'mr-xs': !hiddenTextOnSmallScreen && $slots.default
      }"
    >
      <slot name="icon" />
    </span>

    <span
      v-if="$slots.default"
      class="inline-flex items-center"
      :class="{ 'sr-only sm:not-sr-only': hiddenTextOnSmallScreen }"
    >
      <slot />
    </span>
  </button>
</template>
