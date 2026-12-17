<script setup>
import ArrowTopRightOnSquare from '@/Icons/ArrowTopRightOnSquare.vue'
import ProviderIcon from '@/Components/Account/ProviderIcon.vue'

defineProps({
  provider: {
    type: String,
    required: true
  },
  externalUrl: {
    type: String,
    default: null
  }
})
</script>
<template>
  <div class="absolute right-0 top-0 -mt-s -mr-xs">
    <div class="flex items-center">
      <div
        v-if="externalUrl"
        class="mr-xs flex items-center justify-center p-xs w-7 h-7 rounded-full bg-surface border border-border"
      >
        <a :href="externalUrl" target="_blank" class="link">
          <ArrowTopRightOnSquare class="w-5! h-5!" />
        </a>
      </div>

      <div class="flex items-center justify-center p-m w-8 h-8 rounded-full bg-surface">
        <div>
          <ProviderIcon :provider="provider" />
        </div>
      </div>
    </div>
  </div>
</template>
