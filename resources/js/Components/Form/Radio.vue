<script setup>
import { computed } from 'vue'

const emit = defineEmits(['update:checked'])

const props = defineProps({
  checked: {
    type: [Boolean, String, Number],
    default: false
  },
  value: {
    type: [Boolean, String, Number],
    default: null
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const proxyChecked = computed({
  get() {
    return props.checked
  },

  set(val) {
    emit('update:checked', val)
  }
})
</script>

<template>
  <input
    v-model="proxyChecked"
    type="radio"
    :value="value"
    :disabled="disabled"
    class="rounded-full w-5 h-5 border-border text-primary-500 shadow-xs focus:ring-0 focus:ring-offset-0 focus-visible:shadow-focus disabled:border-border-light-neutral disabled:cursor-not-allowed"
  />
</template>
