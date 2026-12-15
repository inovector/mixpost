<script setup>
defineProps({
  message: {
    type: String,
    default: ''
  }
})
</script>

<template>
  <div v-show="message">
    <p class="text-sm text-fg-error">
      {{ message }}
    </p>
  </div>
</template>
