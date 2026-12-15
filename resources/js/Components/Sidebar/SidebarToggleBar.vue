<script setup>
import SidebarToggleButton from '@/Components/Sidebar/SidebarToggleButton.vue'

defineProps({
  label: {
    type: String,
    default: ''
  }
})

const isOpen = defineModel({ type: Boolean, default: false })
</script>
<template>
  <div
    class="md:hidden shrink-0 px-base h-nav flex items-center gap-s bg-container-neutral border-b border-border inset-shadow-highlight"
  >
    <SidebarToggleButton v-model="isOpen" :label="label" class="shrink-0">
      <template v-if="$slots.icon" #icon>
        <slot name="icon" />
      </template>
    </SidebarToggleButton>

    <div v-if="$slots.default" class="flex-1 min-w-0 flex items-center justify-end">
      <slot />
    </div>
  </div>
</template>
