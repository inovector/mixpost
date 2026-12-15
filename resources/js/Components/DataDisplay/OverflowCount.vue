<script setup>
import PureButton from '@/Components/Button/PureButton.vue'

defineProps({
  count: {
    type: Number,
    required: true
  },
  size: {
    type: String,
    default: ''
  }
})
</script>

<template>
  <!-- A count of what did not fit is an aside, not a label, so it sheds the button's own weight —
       and only `!` beats ButtonCore's `font-semibold`, which a plain `font-normal` loses to. -->
  <PureButton :size="size" class="font-normal!">+{{ count }}</PureButton>
</template>
