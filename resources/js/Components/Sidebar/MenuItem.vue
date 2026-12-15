<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
  url: {
    type: String,
    default: null
  },
  active: {
    type: Boolean,
    default: false
  },
  external: {
    type: Boolean,
    default: false
  },
  externalTarget: {
    type: String,
    default: '_self'
  }
})

const tag = computed(() => {
  if (!props.url) {
    return 'button'
  }

  return props.external ? 'a' : Link
})
</script>
<template>
  <component
    :is="tag"
    :href="url"
    :type="url ? null : 'button'"
    :target="external ? externalTarget : null"
    class="p-xs -mx-xs rounded-default flex flex-row items-center gap-s rtl:space-x-reverse text-start transition-colors ease-in-out duration-200"
    :class="active ? 'bg-container-neutral-strong' : 'hover:bg-container-neutral'"
  >
    <div v-if="$slots.icon" class="shrink-0 text-fg-neutral-secondary">
      <slot name="icon" />
    </div>
    <div class="min-w-0 font-medium text-sm text-fg-neutral-primary">
      <slot />
    </div>
  </component>
</template>
