<script setup>
import ButtonCore from '@/Components/Button/ButtonCore.vue'

defineProps({
  type: {
    type: String,
    default: 'button'
  },
  size: {
    type: String,
    default: ''
  },
  destructive: {
    type: Boolean,
    default: false
  },
  destructiveOnHover: {
    type: Boolean,
    default: false
  },
  linkStyle: {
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
  }
})
</script>

<template>
  <ButtonCore
    :type="type"
    :size="size"
    :is-loading="isLoading"
    :hidden-text-on-small-screen="hiddenTextOnSmallScreen"
    loading-class="justify-start!"
    class="focus:outline-hidden focus-visible:shadow-focus disabled:cursor-not-allowed"
    :class="{
      'text-fg-neutral-secondary hover:text-primary-500':
        !destructive && !destructiveOnHover && !linkStyle,
      'text-fg-neutral-secondary hover:text-fg-danger': destructiveOnHover,
      'text-link hover:text-link-hover': linkStyle,
      'text-fg-danger hover:text-fg-danger-hover': destructive
    }"
  >
    <template v-if="$slots.icon" #icon>
      <slot name="icon" />
    </template>

    <template v-if="$slots.default" #default>
      <slot />
    </template>
  </ButtonCore>
</template>
