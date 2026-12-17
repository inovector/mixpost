<script setup>
import Panel from './Panel.vue'
</script>
<template>
  <div class="md:grid md:grid-cols-3 md:gap-base">
    <div class="md:col-span-1 flex justify-between">
      <div>
        <h3 class="text-lg font-medium text-fg-neutral-primary">
          <slot name="title" />
        </h3>

        <p class="mt-xs text-fg-neutral-secondary">
          <slot name="description" />
        </p>
      </div>
    </div>

    <div class="mt-base md:mt-0 md:col-span-2">
      <Panel>
        <slot />
      </Panel>
    </div>
  </div>
</template>
