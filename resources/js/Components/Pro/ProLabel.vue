<script setup>
import LockClosed from "../../Icons/LockClosed.vue";
import LockOpen from "../../Icons/LockOpen.vue";
import ProStar from "../../Icons/ProStar.vue";

defineProps({
    withTitle: {
        type: Boolean,
        default: true
    },
    paddingClass: {
        type: String,
        default: 'py-[1px] px-1.5'
    },
    name: {
        type: String,
        default: 'Pro'
    },
    icon: {
        type: String,
        default: 'star'
    }
})
</script>
<template>
  <span
    :class="paddingClass"
    class="relative inline-flex items-center rounded-full bg-surface shadow-pro text-[11px] font-semibold text-primary-500"
  >
    <span :class="{ 'sm:mr-[3px]': withTitle }" class="inline-flex">
      <LockClosed v-if="icon === 'lock-closed'" class="w-3! h-3!" />
      <LockOpen v-if="icon === 'lock-open'" class="w-3! h-3!" />
      <ProStar v-if="icon === 'star'" class="w-3! h-3!" />
    </span>

    <span v-if="withTitle" class="inline-flex items-center">{{ name }}</span>
  </span>
</template>
