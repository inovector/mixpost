<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Clipboard from '../../Util/Clipboard'
import ClipboardIcon from '@/Icons/ClipboardMini.vue'
import CheckIcon from '@/Icons/CheckMini.vue'

const props = defineProps({
  href: String,
  as: String,
  linkAs: String,
  linkMethod: {
    type: String,
    default: 'get'
  },
  isActive: {
    type: Boolean,
    default: false
  },
  size: {
    type: String,
    default: 'sm'
  },
  copyable: {
    type: Boolean,
    default: false
  },
  copyText: {
    type: [String, Number],
    default: ''
  },
  copySuccessMessage: {
    type: String,
    default: ''
  },
  copyErrorMessage: {
    type: String,
    default: ''
  }
})

const sizeClass = computed(() => {
  return {
    xs: 'px-xs py-xxs',
    sm: 'px-s py-xs',
    md: 'px-m py-s'
  }[props.size]
})

const classes = computed(() => {
  return `flex items-center gap-xs text-left w-full text-fg-neutral-primary first:rounded-t-default last:rounded-b-default text-sm transition-colors ease-in-out duration-200 ${props.isActive ? 'bg-container-neutral-strong' : 'hover:bg-container-neutral'}`
})

// Flex, so an icon smaller than the line is centred on it rather than sitting on the text baseline.
const iconClass = computed(() => [
  'flex shrink-0',
  props.isActive ? 'text-fg-neutral-primary' : 'text-fg-neutral-secondary'
])

const copied = ref(false)

const copy = () => {
  Clipboard.setSuccessMessage(
    props.copySuccessMessage ? props.copySuccessMessage : 'Copied to clipboard!'
  )
    .setErrorMessage(
      props.copyErrorMessage ? props.copyErrorMessage : 'Failed to copy to clipboard!'
    )
    .copy(props.copyText)
    .then(() => {
      copied.value = true
      setTimeout(() => {
        copied.value = false
      }, 2000)
    })
}
</script>
<template>
  <button
    v-if="as === 'button'"
    type="button"
    :class="[classes, sizeClass, 'outline-hidden focus:outline-hidden']"
    @click="copyable ? copy() : undefined"
  >
    <span v-if="$slots.icon && !copyable" :class="iconClass">
      <slot name="icon" />
    </span>
    <span v-if="copyable" :class="copied ? 'flex shrink-0 text-fg-success' : iconClass">
      <CheckIcon v-if="copied" />
      <slot v-else-if="$slots.icon" name="icon" />
      <ClipboardIcon v-else />
    </span>
    <slot />
  </button>

  <a v-else-if="as === 'a'" :href="href" :class="[classes, sizeClass]">
    <span v-if="$slots.icon" :class="iconClass">
      <slot name="icon" />
    </span>
    <slot />
  </a>

  <div
    v-else-if="as === 'div'"
    :class="[classes, sizeClass, copyable ? 'cursor-pointer' : '']"
    @click="copyable ? copy() : undefined"
  >
    <span v-if="$slots.icon && !copyable" :class="iconClass">
      <slot name="icon" />
    </span>
    <span v-if="copyable" :class="copied ? 'flex shrink-0 text-fg-success' : iconClass">
      <CheckIcon v-if="copied" />
      <slot v-else-if="$slots.icon" name="icon" />
      <ClipboardIcon v-else />
    </span>
    <slot />
  </div>

  <label v-else-if="as === 'label'" :class="[classes, sizeClass, 'cursor-pointer']">
    <!-- The checkbox or radio the label toggles, ahead of the icon -->
    <slot name="control" />
    <span v-if="$slots.icon" :class="iconClass">
      <slot name="icon" />
    </span>
    <slot />
  </label>

  <Link v-else :href="href" :class="[classes, sizeClass]" :as="linkAs" :method="linkMethod">
    <span v-if="$slots.icon" :class="iconClass">
      <slot name="icon" />
    </span>
    <slot />
  </Link>
</template>
