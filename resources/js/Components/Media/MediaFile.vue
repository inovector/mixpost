<script setup>
import { computed } from 'vue'
import ExclamationCircleIcon from '@/Icons/ExclamationCircle.vue'
import VideoSolidIcon from '@/Icons/VideoSolid.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'

const props = defineProps({
  media: {
    type: Object,
    required: true
  },
  imgHeight: {
    type: String,
    default: 'full'
  },
  imgWidthFull: {
    type: Boolean,
    default: true
  },
  imgSquare: {
    type: Boolean,
    default: false
  },
  showCaption: {
    type: Boolean,
    default: true
  }
})

// The caption is what separates the two shapes this component takes: a library card, wide enough
// to carry a line of metadata, and a bare thumbnail embedded in a post.
const isCard = computed(() => props.showCaption)

const hasError = computed(() => Object.prototype.hasOwnProperty.call(props.media, 'error'))

const imgHeightClass = computed(() => {
  return {
    full: 'h-full',
    sm: 'h-20',
    xs: 'h-12'
  }[props.imgHeight]
})

const imgSquareClass = computed(() => {
  return {
    full: 'w-full h-full',
    sm: 'w-20 h-20',
    xs: 'w-10 h-10'
  }[props.imgHeight]
})

const imgClasses = computed(() => {
  if (props.imgSquare) {
    return [
      imgSquareClass.value,
      'aspect-square rounded-square object-cover object-center bg-surface'
    ]
  }

  return [imgHeightClass.value, 'rounded-default', { 'w-full': props.imgWidthFull }]
})

const isGif = computed(() => props.media.mime_type === 'image/gif')

const showTypeBadge = computed(
  () => isCard.value && !!props.media.thumb_url && (props.media.is_video || isGif.value)
)
</script>
<template>
  <!-- Isolated so anything layered inside ranks within the card only. -->
  <figure
    :class="{
      'border border-border rounded-default p-xs bg-container-neutral transition-shadow hover:shadow-card':
        showCaption
    }"
    class="group relative isolate"
  >
    <slot />
    <div class="relative flex rounded-default" :class="{ 'border border-fg-error p-m': hasError }">
      <!-- A thumbnail too small for a caption keeps saying what it is from its corner; on a card
           the same thing is said at the bottom. -->
      <span v-if="!isCard && media.is_video" class="absolute top-0 start-0 mt-1 ms-1">
        <VideoSolidIcon class="w-4! h-4! text-white" />
      </span>

      <div v-if="hasError" class="text-center">
        <ExclamationCircleIcon class="w-8 h-8 mx-auto text-fg-error" />
        <div class="mt-xs">{{ media.name }}</div>
        <div class="mt-xs text-fg-error">
          {{ media.error ? media.error : 'Error uploading media.' }}
        </div>
      </div>

      <img
        v-if="media.thumb_url"
        :src="media.thumb_url"
        :alt="media.name"
        loading="lazy"
        :class="imgClasses"
      />

      <div v-if="showTypeBadge" class="absolute bottom-xs start-xs flex items-center gap-xxs">
        <Badge variant="dark" size="sm" class="font-medium">
          <VideoSolidIcon v-if="media.is_video" class="w-3.5! h-3.5!" />
          <span v-else>GIF</span>
        </Badge>
      </div>
    </div>

    <figcaption v-if="showCaption" class="mt-xs min-w-0">
      <p :title="media.name" class="truncate text-sm text-fg-neutral-primary">{{ media.name }}</p>
      <slot name="credit" />
    </figcaption>
  </figure>
</template>
