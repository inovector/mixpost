<script setup>
import { computed, useSlots } from 'vue'

const props = defineProps({
  withPadding: {
    type: Boolean,
    default: true
  },
  minified: {
    type: Boolean,
    default: false
  },
  fill: {
    type: Boolean,
    default: false
  },
  interactive: {
    type: Boolean,
    default: false
  }
})

const slots = useSlots()

const hasHeader = () => !!(slots.title || slots.action || slots.description)

const padding = computed(() => (props.minified ? 'p-s' : 'p-base'))

const headerGap = computed(() => (props.minified ? 'pb-xs' : 'pb-s'))
</script>
<template>
  <div
    :class="{
      'h-full flex flex-col': fill,
      'hover:border-primary-100 transition-colors ease-in-out duration-200': interactive
    }"
    class="bg-surface border border-border rounded-default text-fg-neutral-primary"
  >
    <div v-if="hasHeader()" :class="[padding, { [headerGap]: $slots.default }]">
      <div v-if="$slots.title || $slots.action" class="flex items-center justify-between gap-s">
        <div
          v-if="$slots.title"
          role="heading"
          aria-level="2"
          :class="minified ? 'text-sm' : 'text-base'"
          class="min-w-0 font-medium"
        >
          <slot name="title" />
        </div>

        <div v-if="$slots.action" class="shrink-0 -my-xs">
          <slot name="action" />
        </div>
      </div>

      <div
        v-if="$slots.description"
        :class="{ 'text-xs': minified }"
        class="text-fg-neutral-secondary mt-xs"
      >
        <slot name="description" />
      </div>
    </div>

    <div
      v-if="$slots.default"
      :class="{
        [padding]: withPadding,
        'pt-0': withPadding && hasHeader(),
        grow: fill
      }"
    >
      <slot />
    </div>
  </div>
</template>
