<script setup>
import { computed, inject, ref } from 'vue'

const props = defineProps({
  active: {
    type: Boolean,
    default: false
  }
})

const vertical = inject('tabsVertical', ref(false))

const orientationClasses = computed(() => {
  if (vertical.value) {
    return [
      'justify-center rounded-default p-xs',
      props.active
        ? 'bg-container-secondary text-primary-500'
        : 'text-primary-500/80 hover:text-primary-500 focus-visible:text-primary-500'
    ]
  }

  return [
    'border-b-4 border-border px-s py-xs mr-s rtl:mr-0 rtl:ml-m last:mr-0 last:rtl:ml-0',
    props.active
      ? 'border-primary-500 text-primary-500'
      : 'border-transparent text-primary-500/80 hover:text-primary-500 focus-visible:text-primary-500 disabled:text-primary-500/80'
  ]
})
</script>
<template>
  <button
    type="button"
    role="tab"
    :aria-selected="active ? 'true' : 'false'"
    :class="orientationClasses"
    class="flex shrink-0 items-center disabled:opacity-30 disabled:cursor-not-allowed text-sm font-semibold focus:outline-hidden focus-visible:shadow-focus transition-colors ease-in-out duration-200"
  >
    <span
      v-if="$slots.icon"
      class="inline-flex"
      :class="{ 'mr-xs rtl:mr-0 rtl:ml-xs': $slots.default }"
    >
      <slot name="icon" />
    </span>

    <slot />
  </button>
</template>
