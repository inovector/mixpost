<script setup>
import { ref } from 'vue'
import Clipboard from '../../Util/Clipboard'
import ClipboardIcon from '@/Icons/Clipboard.vue'
import CheckIcon from '@/Icons/Check.vue'
import PrimaryButton from '../Button/PrimaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'

const props = defineProps({
  component: {
    type: String,
    default: 'PrimaryButton'
  },
  componentSize: {
    type: String,
    default: 'md'
  },
  showText: {
    type: Boolean,
    default: true
  },
  htmlElm: {
    type: [Object, String],
    default: null
  },
  copyText: {
    type: String,
    default: ''
  },
  successMessage: {
    type: String,
    default: ''
  },
  errorMessage: {
    type: String,
    default: ''
  }
})

const copied = ref(null)

const components = {
  PrimaryButton,
  PureButton,
  TertiaryButton
}

const copy = () => {
  Clipboard.setSuccessMessage(
    props.successMessage ? props.successMessage : 'Copied to clipboard!'
  )
    .setErrorMessage(props.errorMessage ? props.errorMessage : 'Failed to copy to clipboard!')
    .copy(props.copyText || props.htmlElm?.innerText)
    .then(() => {
      copied.value = true
      setTimeout(() => {
        copied.value = null
      }, 2000)
    })
    .catch(() => {
      copied.value = false
    })
}

defineExpose({ copy })
</script>
<template>
  <component :is="components[component]" :size="componentSize" @click="copy">
    <template #icon>
      <ClipboardIcon v-if="copied === null" />
      <CheckIcon v-if="copied === true" class="text-fg-success" />
    </template>

    <span v-if="$slots.default">
      <slot />
    </span>
    <span v-if="!$slots.default && showText">
      Copy
    </span>
  </component>
</template>
