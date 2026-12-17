<script setup>
import { computed, ref, onMounted, onUnmounted, watch } from 'vue'
import useOverlayStack from '@/Composables/useOverlayStack'
import XIcon from '@/Icons/XMarkMini.vue'
import ChevronLeftIcon from '@/Icons/ChevronLeftMini.vue'
import ChevronRightIcon from '@/Icons/ChevronRightMini.vue'

const props = defineProps({
  show: {
    type: Boolean,
    default: false
  },
  media: {
    type: Object,
    default: null
  },
  items: {
    type: Array,
    default: () => []
  },
  startIndex: {
    type: Number,
    default: 0
  }
})

const emit = defineEmits(['close'])

const videoRef = ref(null)
const activeIndex = ref(props.startIndex)

const previewItems = computed(() => {
  if (props.items.length) {
    return props.items
  }

  return props.media ? [props.media] : []
})

const current = computed(() => previewItems.value[activeIndex.value] || null)

const isNavigable = computed(() => previewItems.value.length > 1)

const close = () => {
  if (videoRef.value) {
    videoRef.value.pause()
    videoRef.value.removeAttribute('src')
    videoRef.value.load()
  }

  emit('close')
}

const move = step => {
  const total = previewItems.value.length

  activeIndex.value = (activeIndex.value + step + total) % total
}

const onKeydown = e => {
  if (!props.show) {
    return
  }

  if (!isNavigable.value) {
    return
  }

  if (e.key === 'ArrowLeft') {
    move(-1)
  }

  if (e.key === 'ArrowRight') {
    move(1)
  }
}

watch(
  () => props.show,
  value => {
    if (value) {
      activeIndex.value = props.startIndex

      return
    }

    close()
  }
)

useOverlayStack(() => props.show, close)

onMounted(() => document.addEventListener('keydown', onKeydown))

onUnmounted(() => document.removeEventListener('keydown', onKeydown))
</script>

<template>
  <teleport to="body">
    <transition leave-active-class="duration-200">
      <div v-show="show" class="fixed inset-0 z-50 flex items-center justify-center">
        <transition
          enter-active-class="ease-out duration-300"
          enter-from-class="opacity-0"
          enter-to-class="opacity-100"
          leave-active-class="ease-in duration-200"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div v-show="show" class="absolute inset-0 bg-black/80" @click="close" />
        </transition>

        <template v-if="show && isNavigable">
          <button
            aria-label="Previous"
            class="absolute left-m top-1/2 -translate-y-1/2 w-10 h-10 bg-white/90 hover:bg-white rounded-default flex items-center justify-center shadow-lg transition-colors cursor-pointer z-20"
            @click.stop="move(-1)"
          >
            <ChevronLeftIcon class="w-5! h-5! text-black/90" />
          </button>

          <button
            aria-label="Next"
            class="absolute right-m top-1/2 -translate-y-1/2 w-10 h-10 bg-white/90 hover:bg-white rounded-default flex items-center justify-center shadow-lg transition-colors cursor-pointer z-20"
            @click.stop="move(1)"
          >
            <ChevronRightIcon class="w-5! h-5! text-black/90" />
          </button>
        </template>

        <transition
          enter-active-class="ease-out duration-300"
          enter-from-class="opacity-0 scale-95"
          enter-to-class="opacity-100 scale-100"
          leave-active-class="ease-in duration-200"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="opacity-0 scale-95"
        >
          <div v-if="show && current" class="relative z-10 max-w-[90vw] max-h-[90vh] flex flex-col">
            <button
              aria-label="Close"
              class="absolute -top-s -right-s w-8 h-8 bg-white/90 hover:bg-white rounded-default flex items-center justify-center shadow-lg transition-colors cursor-pointer z-20"
              @click="close"
            >
              <XIcon class="w-4! h-4! text-black/90" />
            </button>

            <template v-if="current.is_video">
              <video
                ref="videoRef"
                :key="current.url"
                :src="current.url"
                controls
                autoplay
                class="max-w-[90vw] max-h-[85vh] rounded-default shadow-2xl"
              />
            </template>
            <template v-else>
              <img
                :key="current.url"
                :src="current.url || current.thumb_url"
                :alt="current.name"
                class="max-w-[90vw] max-h-[85vh] object-contain rounded-default shadow-2xl"
              />
            </template>

            <div class="mt-xs flex items-center justify-center gap-xs text-sm text-white/70 px-m">
              <span class="truncate">{{ current.name }}</span>
              <span v-if="isNavigable" class="shrink-0">
                {{ activeIndex + 1 }} / {{ previewItems.length }}
              </span>
            </div>
          </div>
        </transition>
      </div>
    </transition>
  </teleport>
</template>
