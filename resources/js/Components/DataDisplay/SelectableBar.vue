<script setup>
import { ref, watch } from 'vue'
import GhostButton from '@/Components/Button/GhostButton.vue'

const props = defineProps({
  count: {
    type: Number,
    required: true
  }
})

defineEmits(['close'])

// The bar takes a moment to fade out, and a count already back to 0 would flash "0 items selected"
// on the way out, so the label keeps the last real count.
const shownCount = ref(props.count)

watch(
  () => props.count,
  value => {
    if (value) {
      shownCount.value = value
    }
  }
)
</script>
<template>
  <transition
    enter-active-class="transition ease-out duration-200"
    enter-from-class="transform opacity-0 scale-95"
    enter-to-class="transform opacity-100 scale-100"
    leave-active-class="transition ease-in duration-75"
    leave-from-class="transform opacity-100 scale-100"
    leave-to-class="transform opacity-0 scale-95"
  >
    <!-- Above z-10, or the frozen first/last columns of a list paint over the bar. -->
    <div
      v-show="count"
      class="fixed bottom-0 mb-s p-s flex flex-col gap-xs bg-container-overlay backdrop-blur-overlay border border-border-light-neutral shadow-overlay rounded-default mt-1 z-20"
    >
      <div class="flex items-center justify-between gap-base">
        <span class="text-fg-neutral-secondary text-xs font-medium">
          {{ shownCount }} {{ shownCount === 1 ? 'item' : 'items' }} selected
        </span>
        <GhostButton size="xs" @click="$emit('close')">
          Clear selection
        </GhostButton>
      </div>
      <div class="flex items-center">
        <slot />
      </div>
    </div>
  </transition>
</template>
