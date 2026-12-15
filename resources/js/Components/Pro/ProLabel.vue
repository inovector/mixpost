<script setup>
import LockClosed from "../../Icons/LockClosed.vue";
import LockOpen from "../../Icons/LockOpen.vue";

defineProps({
    withTitle: {
        type: Boolean,
        default: true
    },
    paddingClass: {
        type: String,
        default: 'py-[1px] px-1'
    },
    name: {
        type: String,
        default: 'Pro'
    },
    icon: {
        type: String,
        default: 'lock-closed'
    }
})
</script>
<template>
  <span
    :class="paddingClass"
    class="relative inline-flex items-center bg-primary-50 rounded-square text-[11px] font-medium text-primary-500"
  >
    <span :class="{ 'sm:mr-[3px]': withTitle }" class="inline-flex">
      <LockClosed v-if="icon === 'lock-closed'" class="w-3! h-3!" />
      <LockOpen v-if="icon === 'lock-open'" class="w-3! h-3!" />
    </span>

    <span v-if="withTitle" class="inline-flex items-center">{{ name }}</span>
  </span>
</template>
