<script setup>
import { onUnmounted, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import SidebarToggleBar from '@/Components/Sidebar/SidebarToggleBar.vue'

defineProps({
  // Names the open item on the bar that stands in for the sidebar below `md`.
  sidebarLabel: {
    type: String,
    default: ''
  }
})

const FADE_HEIGHT = 40

const tabList = ref(null)
const scrollProgress = ref(0)
const isSidebarOpen = ref(false)

const onScroll = () => {
  scrollProgress.value = Math.min(tabList.value.scrollTop / FADE_HEIGHT, 1)
}

// Sidebar links preserve state, so the panel would otherwise stay open over the page it opened.
const removeStartListener = router.on('start', () => {
  isSidebarOpen.value = false
})

onUnmounted(() => removeStartListener())
</script>
<template>
  <div class="grow flex flex-col md:flex-row w-full mx-auto">
    <SidebarToggleBar v-model="isSidebarOpen" :label="sidebarLabel" />

    <div
      class="shrink-0 md:block md:w-secondary-sidebar bg-canvas border-b md:border-b-0 md:border-r border-border"
      :class="{ hidden: !isSidebarOpen }"
    >
      <div
        class="md:sticky md:top-0 flex flex-col gap-xs max-h-[60vh] md:max-h-[calc(100vh-var(--spacing-nav))] py-xs"
      >
        <div v-if="$slots.sidebarHeader" class="shrink-0 px-base">
          <slot name="sidebarHeader" />
        </div>

        <div
          class="relative min-h-0 flex flex-col"
          :style="{ '--scroll-progress': scrollProgress }"
        >
          <div
            v-if="$slots.sidebarHeader"
            class="pointer-events-none absolute inset-x-0 -top-xs z-10 h-l scroll-blur-fade-b"
          />

          <nav
            ref="tabList"
            class="flex flex-col gap-m min-h-0 overflow-y-auto px-base scroll-fade-t"
            role="tablist"
            @scroll="onScroll"
          >
            <slot name="sidebar" />
          </nav>
        </div>
      </div>
    </div>

    <div class="flex-1 min-w-0 px-base py-base">
      <slot />
    </div>
  </div>
</template>
