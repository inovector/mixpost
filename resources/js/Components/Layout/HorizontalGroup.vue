<script setup>
import { computed } from 'vue'

const gaps = {
  xxs: 'mt-xxs',
  xs: 'mt-xs'
}

const props = defineProps({
  flexColMobile: {
    type: Boolean,
    default: true
  },
  forceFullWidth: {
    type: Boolean,
    default: false
  },
  forceFlexStart: {
    type: Boolean,
    default: false
  },
  removeFullWidthFromDefaultSlot: {
    type: Boolean,
    default: false
  },
  gap: {
    type: String,
    default: 'xs'
  }
})

const gapClass = computed(() => gaps[props.gap])
</script>
<template>
  <div>
    <div
      :class="{ 'w-full': forceFullWidth, 'form-field': !forceFullWidth }"
      class="flex justify-between items-center"
    >
      <div
        class="w-full flex sm:flex-row sm:justify-between"
        :class="{
          'flex-col': flexColMobile,
          'items-start': forceFlexStart,
          'sm:items-center': !forceFlexStart
        }"
      >
        <div
          v-if="$slots.title || $slots.description"
          class="flex flex-col justify-start w-full sm:mr-xs"
        >
          <div v-if="$slots.title" class="text-sm font-medium">
            <slot name="title" />
          </div>

          <div v-if="$slots.description" class="text-xs text-fg-neutral-secondary">
            <slot name="description" />
          </div>
        </div>

        <div
          v-if="$slots.default"
          :class="[{ 'w-full': !removeFullWidthFromDefaultSlot }, gapClass]"
          class="flex justify-start sm:mt-0"
        >
          <slot />
        </div>
      </div>
    </div>

    <div v-if="$slots.footer" :class="gapClass">
      <slot name="footer" />
    </div>
  </div>
</template>
