<script setup>
const props = defineProps({
  modelValue: {
    type: [Boolean, Number],
    default: false
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:modelValue'])

const apply = () => {
  const value = typeof props.modelValue === 'boolean' ? !props.modelValue : props.modelValue ? 0 : 1
  emit('update:modelValue', value)
}
</script>
<template>
  <button
    type="button"
    role="switch"
    :aria-checked="!!modelValue"
    :disabled="disabled"
    class="group flex items-center focus:outline-hidden border-0 p-0 bg-none disabled:cursor-not-allowed"
    @click="apply"
  >
    <slot />
    <span
      :class="
        modelValue
          ? 'justify-end bg-primary-500 border-primary-500'
          : 'justify-start border-border-medium-neutral'
      "
      class="inline-flex items-center px-1 border h-6 w-10 rounded-full transition-colors group-disabled:opacity-50 group-focus-visible:ring-0 group-focus-visible:ring-offset-0 group-focus-visible:shadow-focus"
    >
      <span
        :class="modelValue ? 'bg-primary-context' : 'bg-fg-neutral-secondary'"
        class="block rounded-full w-3 h-3"
      />
    </span>
  </button>
</template>
