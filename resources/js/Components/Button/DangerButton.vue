<script setup>
import ButtonCore from '@/Components/Button/ButtonCore.vue'

defineProps({
  type: {
    type: String,
    default: 'button'
  },
  size: {
    type: String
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
    loading-class="bg-danger"
    loading-color-class="text-white"
    class="bg-danger border border-transparent text-white hover:bg-danger-hover active:bg-danger-active focus:outline-hidden focus-visible:bg-danger-hover focus-visible:shadow-focus disabled:bg-danger-muted disabled:text-fg-neutral-secondary disabled:cursor-not-allowed"
  >
    <template v-if="$slots.icon" #icon>
      <slot name="icon" />
    </template>

    <template v-if="$slots.default" #default>
      <slot />
    </template>
  </ButtonCore>
</template>
