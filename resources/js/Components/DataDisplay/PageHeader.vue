<script setup>
import useMounted from '@/Composables/useMounted'
import InfoTooltip from '@/Components/DataDisplay/InfoTooltip.vue'

defineOptions({ inheritAttrs: false })

defineProps({
  title: {
    required: true,
    type: String
  },
  description: {
    type: String,
    default: ''
  }
})

const { isMounted } = useMounted()
</script>
<template>
  <Teleport v-if="isMounted" to="#pageNav">
    <div class="w-full min-w-0 flex items-center justify-between gap-s">
      <div class="min-w-0 flex items-center gap-xs">
        <slot name="beforeTitle" />

        <h1 class="min-w-0 font-medium text-base leading-tight truncate">
          <slot name="title">{{ title }}</slot>
        </h1>

        <InfoTooltip v-if="description" :text="description" />

        <slot name="afterTitle" />
      </div>

      <div v-if="$slots.default" class="shrink-0 flex items-center">
        <slot />
      </div>
    </div>
  </Teleport>
</template>
