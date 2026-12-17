<script setup>
import { computed } from 'vue'
import Video from '@/Components/ProviderGallery/Pixelfed/Video.vue'

const props = defineProps({
  media: {
    type: Array,
    required: true
  }
})

// A Pixelfed post shows one item at a time. With more than one, the dots say it is a carousel.
const firstItem = computed(() => props.media[0])
const hasMultiple = computed(() => props.media.length > 1)
</script>
<template>
  <div v-if="media.length" class="relative overflow-hidden">
    <Video v-if="firstItem.is_video" :media="firstItem" />
    <div v-else class="h-[308.25px]">
      <img
        :src="firstItem.thumb_url"
        draggable="false"
        class="h-full w-full object-cover object-center"
        alt="Image"
      />
    </div>

    <div
      v-if="hasMultiple"
      class="absolute inset-x-0 bottom-2 flex justify-center items-center gap-1.5 pointer-events-none"
      aria-hidden="true"
    >
      <span
        v-for="(_, index) in media"
        :key="index"
        :class="index === 0 ? 'bg-white' : 'bg-white/60'"
        class="w-1.5 h-1.5 rounded-full shadow-[0_0_2px_rgba(0,0,0,0.6)]"
      ></span>
    </div>
  </div>
</template>
