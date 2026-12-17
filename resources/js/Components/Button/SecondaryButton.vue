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
    loading-class="bg-transparent"
    loading-color-class="text-primary-500"
    class="text-primary-500 bg-container-secondary hover:bg-container-secondary-hover active:bg-container-secondary-hover active:inset-shadow-pressed focus:outline-hidden focus-visible:bg-container-secondary-hover focus-visible:shadow-focus disabled:bg-container-neutral-strong disabled:text-fg-neutral-secondary disabled:cursor-not-allowed"
  >
    <template v-if="$slots.icon" #icon>
      <slot name="icon" />
    </template>

    <template v-if="$slots.default" #default>
      <slot />
    </template>
  </ButtonCore>
</template>
