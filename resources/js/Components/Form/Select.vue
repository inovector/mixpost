<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'

const sizes = {
  sm: 'h-8 py-xxs',
  md: 'h-9 py-1.5'
}

const props = defineProps({
  modelValue: {
    type: [String, Number, Boolean],
    default: ''
  },
  size: {
    type: String,
    default: 'md'
  },
  error: {
    type: Boolean,
    default: false
  }
})

defineEmits(['update:modelValue'])

const sizeClass = computed(() => sizes[props.size])

const select = ref(null)

onMounted(() => {
  if (select.value.hasAttribute('autofocus')) {
    nextTick(() => {
      select.value.focus()
    })
  }
})
</script>

<template>
  <select
    ref="select"
    :value="modelValue"
    :class="[
      sizeClass,
      error
        ? 'border-border-alert-danger shadow-input-danger'
        : 'border-border-medium-neutral shadow-input'
    ]"
    class="w-full rounded-default pl-s pr-10 border bg-transparent ring-0 focus:bg-surface focus:border-border-focus focus:shadow-input-focus disabled:bg-container-mirrored-light disabled:cursor-not-allowed outline-hidden transition-all ease-in-out duration-200"
    @change="$emit('update:modelValue', $event.target.value)"
  >
    <slot />
  </select>
</template>
