<script setup>
import { computed } from 'vue'
import { providerAppearance } from '@/Constants/ProviderAppearance'

const props = defineProps({
  provider: {
    type: String,
    required: true
  },
  inheritColor: {
    type: Boolean,
    default: false
  }
})

const appearance = computed(() => providerAppearance(props.provider))
</script>
<template>
  <component
    :is="appearance.icon"
    :class="inheritColor ? null : appearance.text"
    aria-hidden="true"
  />
</template>
