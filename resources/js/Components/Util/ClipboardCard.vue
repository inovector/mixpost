<script setup>
import { ref } from 'vue'
import ClipboardButton from './ClipboardButton.vue'

defineProps({
  fullWidth: {
    type: Boolean,
    default: false
  },
  singleLine: {
    type: Boolean,
    default: false
  }
})

const codeElm = ref('')
const clipboard = ref(null)
</script>
<template>
  <div
    class="flex items-center gap-xs ps-s pe-xxs py-xxs text-sm bg-surface border border-border-medium-neutral hover:border-primary-200 focus-within:border-border-focus focus-within:shadow-input-focus rounded-default transition ease-in-out duration-200"
    :class="fullWidth ? 'w-full' : 'w-fit max-w-full md:max-w-(--container-md)'"
  >
    <code
      ref="codeElm"
      :class="singleLine ? 'whitespace-nowrap overflow-x-auto py-xxs' : 'break-all'"
      class="grow min-w-0 select-all cursor-pointer"
      @click="clipboard?.copy()"
    >
      <slot />
    </code>

    <ClipboardButton
      ref="clipboard"
      v-tooltip="'Copy'"
      :aria-label="'Copy'"
      :html-elm="codeElm"
      :show-text="false"
      component="PureButton"
      component-size="sm"
      class="shrink-0"
    />
  </div>
</template>
