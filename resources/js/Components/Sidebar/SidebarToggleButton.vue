<script setup>
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import QueueListMiniIcon from '@/Icons/QueueListMini.vue'

defineProps({
  label: {
    type: String,
    default: ''
  }
})

const isOpen = defineModel({ type: Boolean, default: false })
</script>
<template>
  <TertiaryButton
    v-tooltip="label || 'Menu'"
    :aria-label="label || 'Menu'"
    :aria-expanded="isOpen"
    size="sm"
    :class="{ 'bg-container-secondary-hover border-transparent': isOpen }"
    @click="isOpen = !isOpen"
  >
    <template #icon>
      <slot name="icon">
        <QueueListMiniIcon />
      </slot>
    </template>
  </TertiaryButton>
</template>
