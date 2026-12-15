<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
  href: {
    type: String,
    required: true
  },
  method: {
    type: String,
    default: 'get'
  },
  as: {
    type: String,
    default: 'a'
  },
  native: {
    type: Boolean,
    default: false
  },
  type: {
    type: String,
    default: null
  },
  hiddenTextOnSmallScreen: {
    type: Boolean,
    default: false
  },
  // Sizes the text and its icon together, so the icon never needs a class of its own.
  size: {
    type: String,
    default: ''
  }
})

const sizes = {
  xs: { text: 'text-xs', icon: '*:size-3.5!' },
  sm: { text: 'text-sm', icon: '*:size-4!' }
}

const size = computed(() => sizes[props.size] || { text: '', icon: '' })

const classes = computed(() => [
  'relative inline-flex items-center rounded-default focus:outline-hidden focus-visible:shadow-focus text-fg-neutral-secondary hover:text-primary-500 transition-colors ease-in-out duration-200',
  size.value.text
])
</script>
<template>
  <a v-if="native" :href="href" :class="classes">
    <span
      v-if="$slots.icon"
      class="inline-flex"
      :class="{
        [size.icon]: size.icon,
        'sm:mr-xs': $slots.default,
        'mr-0 sm:mr-xs': hiddenTextOnSmallScreen,
        'mr-xs': !hiddenTextOnSmallScreen && $slots.default
      }"
    >
      <slot name="icon" />
    </span>

    <!-- min-w-0 lets the text shrink, so a link in a tight row can truncate -->
    <span
      v-if="$slots.default"
      class="min-w-0"
      :class="{ 'sr-only sm:not-sr-only': hiddenTextOnSmallScreen }"
    >
      <slot />
    </span>
  </a>

  <Link v-else :href="href" :method="method" :as="as" :type="type" :class="classes">
    <span
      v-if="$slots.icon"
      class="inline-flex"
      :class="{
        [size.icon]: size.icon,
        'sm:mr-xs': $slots.default,
        'mr-0 sm:mr-xs': hiddenTextOnSmallScreen,
        'mr-xs': !hiddenTextOnSmallScreen && $slots.default
      }"
    >
      <slot name="icon" />
    </span>

    <span
      v-if="$slots.default"
      class="min-w-0 inline-flex items-center"
      :class="{ 'sr-only sm:not-sr-only': hiddenTextOnSmallScreen }"
    >
      <slot />
    </span>
  </Link>
</template>
