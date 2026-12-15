<script setup>
import { computed } from 'vue'
import Alert from '@/Components/Util/Alert.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'

const props = defineProps({
  isConfigured: {
    type: Object,
    required: true
  }
})

const any = computed(() => {
  return Object.keys(props.isConfigured).some(service => {
    return !['giphy', 'unsplash'].includes(service) && props.isConfigured[service] !== true
  })
})
</script>
<template>
  <div v-if="any" class="mb-m">
    <Alert variant="warning" :closeable="false" class="mb-m">
      <p v-if="!isConfigured.facebook">You have not configured Facebook service.</p>
      <p v-if="!isConfigured.twitter">You have not configured X service.</p>
      <p class="mt-xs">Click on the button below to configure the third-party services.</p>
    </Alert>

    <PrimaryButton :href="route('mixpost.services.index')">Configure services</PrimaryButton>
  </div>
</template>
