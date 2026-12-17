<script setup>
import { nextTick, onMounted, ref } from 'vue'

defineProps({
  modelValue: {
    type: String,
    default: ''
  },
  error: {
    type: Boolean,
    default: false
  }
})

defineEmits(['update:modelValue'])

const textarea = ref(null)

const focus = () => textarea.value?.focus()

onMounted(() => {
  if (textarea.value.hasAttribute('autofocus')) {
    nextTick(() => {
      focus()
    })
  }
})

defineExpose({ focus })
</script>

<template>
  <textarea
    ref="textarea"
    :value="modelValue"
    :class="
      error
        ? 'border-border-alert-danger shadow-input-danger'
        : 'border-border-medium-neutral shadow-input'
    "
    class="w-full rounded-default px-s py-1.5 border bg-transparent ring-0 focus:bg-surface focus:border-border-focus focus:shadow-input-focus disabled:bg-container-mirrored-light disabled:cursor-not-allowed outline-hidden transition-all ease-in-out duration-200"
    @input="$emit('update:modelValue', $event.target.value)"
  ></textarea>
</template>
