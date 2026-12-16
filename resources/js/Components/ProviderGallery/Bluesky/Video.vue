<script setup>
import { ref } from 'vue'
import PlayIcon from '@/Icons/PlayMini.vue'

const isOpen = ref(false)

defineProps({
  media: {
    type: Object,
    required: true
  }
})
</script>
<template>
  <div class="relative">
    <div v-if="!isOpen" class="w-full h-full absolute flex items-center justify-center">
      <button
        aria-label="Play"
        class="w-16 h-16 border-2 border-white rounded-full flex items-center justify-center text-white bg-twitter"
        @click="isOpen = true"
      >
        <PlayIcon class="w-10! h-10!" />
      </button>
    </div>

    <template v-if="media.thumb_url && !isOpen">
      <img
        :src="media.thumb_url"
        draggable="false"
        class="rounded-default h-full w-full"
        alt="Image"
      />
    </template>

    <div v-if="!media.thumb_url && !isOpen" class="w-full aspect-video rounded-default bg-black"></div>

    <video v-if="isOpen" class="w-auto h-full mx-auto" controls autoplay>
      <source :src="media.url" :type="media.mime_type" />
      Your browser does not support the video tag.
    </video>
  </div>
</template>
