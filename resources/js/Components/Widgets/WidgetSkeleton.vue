<script setup>
defineProps({
  lines: {
    type: Number,
    default: 3
  }
})
</script>
<template>
  <div class="bg-surface border border-border rounded-default p-base">
    <div class="h-4 w-32 rounded-default bg-container-neutral animate-pulse" />

    <div class="mt-base flex flex-col gap-xs">
      <div
        v-for="line in lines"
        :key="line"
        :style="{ width: `${100 - line * 12}%` }"
        class="h-3 rounded-default bg-container-neutral animate-pulse"
      />
    </div>
  </div>
</template>
