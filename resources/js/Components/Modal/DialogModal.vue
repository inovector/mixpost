<script setup>
import Modal from '@/Components/Modal/Modal.vue'
import PureButton from '../Button/PureButton.vue'
import X from '@/Icons/XMarkMini.vue'

const emit = defineEmits(['close'])

defineProps({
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
  scrollableBody: {
    type: Boolean,
    default: false
  },
  zIndexClass: {
    type: String,
    default: 'z-10'
  }
})

const close = () => {
  emit('close')
}
</script>

<template>
  <Modal
    :show="show"
    :max-width="maxWidth"
    :closeable="closeable"
    :dialog-class="scrollableBody ? 'overflow-hidden' : ''"
    :z-index-class="zIndexClass"
    @close="close"
  >
    <div class="w-full h-full min-h-full max-h-max relative overflow-x-hidden overflow-y-auto">
      <div class="flex flex-col h-full w-full">
        <div
          v-if="$slots.header"
          class="flex justify-between px-base pt-m pb-xs text-sm font-medium text-fg-neutral-primary"
        >
          <slot name="header" />

          <template v-if="closeable">
            <PureButton aria-label="Close" @click="close"><X /></PureButton>
          </template>
        </div>

        <div
          class="p-base h-full overflow-x-hidden overflow-y-auto"
          :class="{ 'pt-xs': $slots.header }"
        >
          <slot name="body" />
        </div>

        <div
          v-if="$slots.footer"
          class="flex flex-row justify-end gap-xs px-base py-m border-t border-border text-right"
        >
          <slot name="footer" />
        </div>
      </div>
    </div>
  </Modal>
</template>
