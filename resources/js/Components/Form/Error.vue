<script setup>
defineProps({
  message: {
    type: String,
    default: ''
  }
})
</script>
<template>
  <p v-if="message" class="text-fg-error text-sm">{{ message }}</p>
</template>
