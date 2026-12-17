<script setup>
import { computed } from 'vue'
import useOverlayStack from '@/Composables/useOverlayStack'

const props = defineProps({
  show: {
    type: Boolean,
    default: false
  },
  maxWidth: {
    type: String,
    default: '2xl'
  },
  closeable: {
    type: Boolean,
    default: true
  },
  dialogClass: {
    type: String
  },
  zIndexClass: {
    type: String,
    default: 'z-30'
  }
})

const emit = defineEmits(['close'])

const close = () => {
  if (props.closeable) {
    emit('close')
  }
}

useOverlayStack(() => props.show, close)

const maxWidthClass = computed(() => {
  return {
    sm: 'sm:max-w-(--container-sm)',
    md: 'sm:max-w-(--container-md)',
    lg: 'sm:max-w-(--container-lg)',
    xl: 'sm:max-w-(--container-xl)',
    '2xl': 'sm:max-w-(--container-2xl)',
    '3xl': 'sm:max-w-(--container-3xl)',
    '4xl': 'sm:max-w-(--container-4xl)',
    '5xl': 'sm:max-w-(--container-5xl)'
  }[props.maxWidth]
})
</script>

<template>
  <teleport to="body">
    <transition leave-active-class="duration-200">
      <div
        v-show="show"
        :class="[zIndexClass, { 'modal-visible': show }]"
        class="fixed inset-0 overflow-y-auto px-s py-base sm:px-0"
        scroll-region
      >
        <transition
          enter-active-class="ease-out duration-300"
          enter-from-class="opacity-0"
          enter-to-class="opacity-100"
          leave-active-class="ease-in duration-200"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div
            v-show="show"
            class="fixed inset-0 transform-[translateX(--spacing(0))] transition-all"
            @click="close"
          >
            <div class="absolute inset-0 bg-black/60" />
          </div>
        </transition>

        <transition
          enter-active-class="ease-out duration-300"
          enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
          enter-to-class="opacity-100 translate-y-0 sm:scale-100"
          leave-active-class="ease-in duration-200"
          leave-from-class="opacity-100 translate-y-0 sm:scale-100"
          leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        >
          <div v-show="show" class="flex flex-col h-full">
            <div
              class="bg-surface rounded-default transform-[translateX(--spacing(0))] transition-all sm:w-full sm:mx-auto"
              :class="[maxWidthClass, dialogClass]"
            >
              <slot v-if="show" />
            </div>
          </div>
        </transition>
      </div>
    </transition>
  </teleport>
</template>
