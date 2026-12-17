<script setup>
import { computed, useAttrs } from 'vue'
import { Link } from '@inertiajs/vue3'
import omit from 'lodash/omit'
import Preloader from '@/Components/Util/Preloader.vue'

defineOptions({
  inheritAttrs: false
})

const sizes = {
  xs: 'min-h-7 px-2 py-1 text-xs',
  sm: 'min-h-8 px-3 py-1 text-sm',
  md: 'min-h-9 px-4 py-1.5 text-sm',
  lg: 'min-h-10 px-4 py-2 text-sm'
}

const props = defineProps({
  type: {
    type: String,
    default: 'button'
  },
  size: {
    type: String,
    default: 'md'
  },
  href: {
    type: String,
    default: null
  },
  native: {
    type: Boolean,
    default: false
  },
  isLoading: {
    type: Boolean,
    default: false
  },
  hiddenTextOnSmallScreen: {
    type: Boolean,
    default: false
  },
  // Opts a loading button back into the greyed-out disabled look it would otherwise drop.
  keepDisabledStyle: {
    type: Boolean,
    default: false
  },
  weightClass: {
    type: String,
    default: 'font-medium'
  },
  loadingClass: {
    type: String,
    default: ''
  },
  loadingColorClass: {
    type: String,
    default: ''
  }
})

const sizeClass = computed(() => sizes[props.size])

const preloaderSize = computed(() => (props.size === 'md' || props.size === 'lg' ? 'md' : 'sm'))

const tag = computed(() => {
  if (!props.href) {
    return 'button'
  }

  return props.native ? 'a' : Link
})

const tagProps = computed(() => (props.href ? { href: props.href } : { type: props.type }))

const attrs = useAttrs()

const isDisabled = computed(() => {
  const { disabled } = attrs

  return disabled !== undefined && disabled !== null && disabled !== false
})

// A button that is loading is busy, not dead: the `disabled` attribute comes off for as long as
// the spinner runs, so the disabled palette does not paint over it, and `keepDisabledStyle` opts
// back into the greyed-out look.
const isBusy = computed(() => props.isLoading && isDisabled.value && !props.keepDisabledStyle)

// While it loads it ignores clicks — whether or not the caller also disabled it — so a second
// click cannot send the request twice. It stays focusable, so a keyboard user keeps their place.
const forwardedAttrs = computed(() => {
  if (!props.isLoading) {
    return attrs
  }

  return omit(attrs, isBusy.value ? ['disabled', 'onClick'] : ['onClick'])
})

const blockWhileLoading = event => {
  if (props.isLoading) {
    event.preventDefault()
  }
}
</script>

<template>
  <component
    :is="tag"
    v-bind="{ ...tagProps, ...forwardedAttrs }"
    :aria-busy="isLoading || null"
    :aria-disabled="isLoading || null"
    :class="[sizeClass, weightClass]"
    class="relative inline-flex items-center rounded-default transition ease-in-out duration-200"
    @click="blockWhileLoading"
  >
    <span
      v-if="$slots.icon"
      class="inline-flex"
      :class="{
        'sm:mr-xs sm:rtl:mr-0 sm:rtl:ml-xs': $slots.default,
        'mr-0 sm:mr-xs sm:rtl:mr-0 sm:rtl:ml-xs': hiddenTextOnSmallScreen,
        'mr-xs rtl:mr-0 rtl:ml-xs': !hiddenTextOnSmallScreen && $slots.default,
        'opacity-0': isLoading
      }"
    >
      <slot name="icon" />
    </span>

    <span
      v-if="$slots.default"
      class="inline-flex items-center"
      :class="{ 'sr-only sm:not-sr-only': hiddenTextOnSmallScreen, 'opacity-0': isLoading }"
    >
      <slot />
    </span>

    <Preloader
      v-if="isLoading"
      :size="preloaderSize"
      :color="loadingColorClass"
      :opacity="0"
      :class="loadingClass"
      rounded
    />
  </component>
</template>
