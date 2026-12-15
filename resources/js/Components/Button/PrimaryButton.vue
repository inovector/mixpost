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
  }
})
</script>

<template>
  <ButtonCore
    :type="type"
    :size="size"
    :href="href"
    :native="native"
    :is-loading="isLoading"
    :hidden-text-on-small-screen="hiddenTextOnSmallScreen"
    loading-class="bg-primary-500"
    loading-color-class="text-primary-context"
    class="bg-primary-500 border border-transparent text-primary-context hover:bg-primary-hover active:bg-primary-active focus:outline-hidden focus-visible:bg-primary-hover focus-visible:shadow-focus disabled:bg-primary-200 disabled:text-fg-neutral-secondary disabled:cursor-not-allowed"
  >
    <template v-if="$slots.icon" #icon>
      <slot name="icon" />
    </template>

    <template v-if="$slots.default" #default>
      <slot />
    </template>
  </ButtonCore>
</template>
