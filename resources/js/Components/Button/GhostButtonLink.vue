<script setup>
import ButtonCore from '@/Components/Button/ButtonCore.vue'

defineProps({
  href: {
    type: String,
    required: true
  },
  size: {
    type: String
  },
  native: {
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
    :href="href"
    :size="size"
    :native="native"
    :hidden-text-on-small-screen="hiddenTextOnSmallScreen"
    class="bg-transparent border border-transparent text-primary-500 hover:bg-container-neutral-strong hover:text-primary-700 active:bg-container-neutral-stronger focus:outline-hidden focus-visible:bg-container-neutral-strong focus-visible:shadow-focus"
  >
    <template v-if="$slots.icon" #icon>
      <slot name="icon" />
    </template>

    <template v-if="$slots.default" #default>
      <slot />
    </template>
  </ButtonCore>
</template>
