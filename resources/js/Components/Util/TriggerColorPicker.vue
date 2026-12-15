<script setup>
import { defineAsyncComponent, ref } from 'vue'
import DialogModal from '../Modal/DialogModal.vue'
import PrimaryButton from '../Button/PrimaryButton.vue'
import TertiaryButton from '../Button/TertiaryButton.vue'

// Only rendered inside the modal; keeps the iro.js bundle off the pages that merely display a color.
const ColorPicker = defineAsyncComponent(() => import('../Package/ColorPicker.vue'))

const props = defineProps({
  color: {
    required: true,
    type: String
  },
  title: {
    type: String,
    default: ''
  },
  colors: {
    type: Array,
    default: undefined
  },
  confirmLabel: {
    type: String,
    default: ''
  },
  isLoading: {
    type: Boolean,
    default: false
  },
  closeOnUpdate: {
    type: Boolean,
    default: true
  }
})

const emit = defineEmits(['update'])

const show = ref(false)
const selected = ref(null)

const open = () => {
  selected.value = props.color

  show.value = true
}

const close = () => {
  show.value = false
}

const done = () => {
  emit('update', selected.value)

  if (props.closeOnUpdate) {
    close()
  }
}

defineExpose({ open, close })
</script>
<template>
  <div v-if="$slots.default" role="button" @click="open">
    <slot />
  </div>

  <DialogModal :show="show" max-width="md" @close="close">
    <template #header>
      {{ title || 'Color Picker' }}
    </template>
    <template #body>
      <template v-if="show">
        <div v-if="$slots.preview" class="mb-m">
          <slot name="preview" :color="selected" />
        </div>

        <ColorPicker v-model="selected" :colors="colors" />
      </template>
    </template>
    <template #footer>
      <TertiaryButton :disabled="isLoading" @click="close">
        Cancel
      </TertiaryButton>
      <PrimaryButton :is-loading="isLoading" :disabled="isLoading" @click="done">
        {{ confirmLabel || 'Done' }}
      </PrimaryButton>
    </template>
  </DialogModal>
</template>
