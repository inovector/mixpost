<script setup>
defineProps({
  title: {
    type: String,
    required: true
  },
  description: {
    type: String,
    default: ''
  }
})
</script>
<template>
  <div>
    <div class="pt-l flex flex-col items-center text-center">
      <div
        class="size-12 flex items-center justify-center rounded-square bg-container-accent text-fg-accent"
      >
        <slot name="icon" />
      </div>

      <h2 class="mt-base text-lg font-semibold">{{ title }}</h2>

      <p v-if="description" class="mt-xs max-w-(--container-md) text-fg-neutral-secondary">
        {{ description }}
      </p>

      <slot />
    </div>

    <div
      v-if="$slots.preview"
      aria-hidden="true"
      class="mt-xl mx-auto max-w-(--container-4xl) pointer-events-none select-none mask-b-from-30%"
    >
      <slot name="preview" />
    </div>
  </div>
</template>
