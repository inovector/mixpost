<script setup>
import { useId } from 'vue'

// Each instance names its own gradient: a shared id breaks every copy once the first one is hidden.
const gradientId = `pro-star-${useId()}`
</script>
<template>
  <svg class="size-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
      <linearGradient :id="gradientId" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0" stop-color="#ee6fb5" />
        <stop offset="1" stop-color="#9b5bd4" />
      </linearGradient>
    </defs>
    <path
      :fill="`url(#${gradientId})`"
      d="M12 1.5c.6 5.6 4.9 9.9 10.5 10.5-5.6.6-9.9 4.9-10.5 10.5-.6-5.6-4.9-9.9-10.5-10.5C7.1 11.4 11.4 7.1 12 1.5Z"
    />
  </svg>
</template>
