<script setup>
import { computed } from 'vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import ChevronDown from '@/Icons/ChevronDownMini.vue'

const sizes = {
  sm: 'h-8 py-xxs',
  md: 'h-9 py-1.5'
}

const props = defineProps({
  label: {
    type: String,
    default: ''
  },
  detail: {
    type: String,
    default: ''
  },
  size: {
    type: String,
    default: 'md'
  },
  ariaLabel: {
    type: String,
    default: ''
  },
  placement: {
    type: String,
    default: 'bottom-start'
  },
  widthClasses: {
    type: String,
    default: 'w-[240px]'
  },
  headerPadding: {
    type: String,
    default: 'p-0'
  },
  closeableOnContent: {
    type: Boolean,
    default: true
  },
  hiddenLabelOnSmallScreen: {
    type: Boolean,
    default: false
  }
})

defineEmits(['close'])

const sizeClass = computed(() => sizes[props.size])
</script>
<template>
  <Dropdown
    :placement="placement"
    :width-classes="widthClasses"
    :header-padding="headerPadding"
    :closeable-on-content="closeableOnContent"
    @close="$emit('close')"
  >
    <template #trigger="{ shown }">
      <button
        type="button"
        :aria-label="ariaLabel || label"
        :aria-expanded="shown"
        :class="[
          sizeClass,
          shown
            ? 'bg-surface border-border-focus shadow-input-focus'
            : 'bg-transparent border-border-medium-neutral shadow-input'
        ]"
        class="flex items-center gap-s px-s text-sm rounded-default border ring-0 focus-visible:bg-surface focus-visible:border-border-focus focus-visible:shadow-input-focus disabled:bg-container-mirrored-light disabled:cursor-not-allowed outline-hidden transition-all ease-in-out duration-200"
      >
        <span v-if="$slots.icon" class="shrink-0 text-fg-neutral-secondary [&>svg]:size-4">
          <slot name="icon" />
        </span>

        <span
          class="truncate text-fg-neutral-primary"
          :class="{ 'max-sm:hidden': hiddenLabelOnSmallScreen }"
        >
          <slot name="label">{{ label }}</slot>
        </span>

        <span v-if="detail || $slots.detail" class="truncate text-xs text-fg-neutral-secondary">
          <slot name="detail">{{ detail }}</slot>
        </span>

        <ChevronDown
          class="shrink-0 w-3.5 h-3.5 text-fg-neutral-secondary"
          :class="hiddenLabelOnSmallScreen ? 'max-sm:hidden sm:ml-xs' : 'ml-xs'"
        />
      </button>
    </template>

    <template v-if="$slots.header" #header>
      <slot name="header" />
    </template>

    <template #content="{ close }">
      <slot name="content" :close="close" />
    </template>
  </Dropdown>
</template>
