<script setup>
import { computed } from 'vue'
import XIcon from '@/Icons/XMarkMini.vue'
import ArrowPathIcon from '@/Icons/ArrowPathMini.vue'
import CheckIcon from '@/Icons/Check.vue'
import ExclamationCircleIcon from '@/Icons/ExclamationCircle.vue'
import PureButton from '@/Components/Button/PureButton.vue'

const props = defineProps({
  fileName: {
    type: String,
    required: true
  },
  progress: {
    type: Number,
    default: 0
  },
  status: {
    type: String,
    default: 'pending' // pending, uploading, complete, error
  },
  phase: {
    type: String,
    default: null // initiating, uploading, completing (chunked upload sub-phase)
  },
  error: {
    type: String,
    default: null
  }
})

defineEmits(['cancel', 'retry'])

// The chunked flow waits on a slow server round-trip (e.g. S3 multipart init) before any bytes move
const isPreparing = computed(() => props.status === 'uploading' && props.phase === 'initiating')

const statusText = computed(() => {
  if (isPreparing.value) {
    return 'Preparing…'
  }

  switch (props.status) {
    case 'pending':
      return 'Waiting…'
    case 'uploading':
      return `${props.progress}%`
    case 'complete':
      return 'Complete'
    case 'error':
      return props.error || 'Upload failed'
    default:
      return ''
  }
})

const canCancel = computed(() => {
  return props.status === 'pending' || props.status === 'uploading' || props.status === 'error'
})

const canRetry = computed(() => {
  return props.status === 'error'
})

const progressBarClasses = computed(() => {
  if (props.status === 'error') {
    return 'bg-fg-error'
  }
  if (props.status === 'complete') {
    return 'bg-fg-success'
  }
  return 'bg-primary-500'
})
</script>
<template>
  <div
    class="flex items-center px-m py-s bg-surface border-b last:border-b-0 border-border-light-neutral"
  >
    <div class="flex-1 min-w-0">
      <div class="text-sm truncate" :title="fileName">{{ fileName }}</div>
      <div class="w-full bg-container-neutral-stronger rounded-full h-1.5 mt-xs overflow-hidden">
        <div
          v-if="isPreparing"
          class="h-1.5 w-2/5 rounded-full bg-primary-500 upload-indeterminate"
        ></div>
        <div
          v-else
          class="h-1.5 rounded-full transition-all duration-300"
          :class="progressBarClasses"
          :style="{ width: `${progress}%` }"
        ></div>
      </div>
      <div
        class="text-xs mt-xs"
        :class="{
          'text-fg-neutral-secondary': status === 'pending' || status === 'uploading',
          'text-fg-success': status === 'complete',
          'text-fg-error': status === 'error'
        }"
      >
        <span v-if="status === 'complete'" class="flex items-center gap-1">
          <CheckIcon class="!w-3 !h-3" />
          {{ statusText }}
        </span>
        <span v-else-if="status === 'error'" class="flex items-center gap-1">
          <ExclamationCircleIcon class="!w-3 !h-3" />
          {{ statusText }}
        </span>
        <span v-else-if="isPreparing" class="flex items-center gap-1">
          <ArrowPathIcon class="w-3! h-3! animate-spin" />
          {{ statusText }}
        </span>
        <span v-else>{{ statusText }}</span>
      </div>
    </div>
    <div class="ml-s flex items-center gap-xs">
      <PureButton v-if="canCancel" aria-label="Cancel" @click="$emit('cancel')">
        <template #icon>
          <XIcon class="!w-4 !h-4" />
        </template>
      </PureButton>
      <PureButton v-if="canRetry" aria-label="Retry" @click="$emit('retry')">
        <template #icon>
          <ArrowPathIcon class="!w-4 !h-4" />
        </template>
      </PureButton>
    </div>
  </div>
</template>
<style scoped>
.upload-indeterminate {
  animation: upload-indeterminate 1.1s ease-in-out infinite;
}

@keyframes upload-indeterminate {
  0% {
    margin-left: -40%;
  }
  100% {
    margin-left: 100%;
  }
}
</style>
