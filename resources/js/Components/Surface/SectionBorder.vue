<script setup>
defineProps({
  contrasted: {
    type: Boolean,
    default: false
  }
})
</script>
<template>
  <div class="hidden sm:block">
    <div class="py-base">
      <div
        class="border-t"
        :class="{ 'border-border-light-neutral': !contrasted, 'border-border': contrasted }"
      ></div>
    </div>
  </div>
</template>
