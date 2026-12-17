<script setup>
import { computed } from 'vue'
import DocumentIcon from '@/Icons/Document.vue'

const props = defineProps({
  href: {
    type: String,
    default: '#'
  },
  name: {
    type: String,
    default: ''
  }
})

const linkText = computed(() => (props.name ? `${props.name} setup guide` : 'documentation'))
</script>
<template>
  <div class="flex items-center">
    <span><DocumentIcon class="w-4! h-4! mr-xs" /></span>
    <span>Read the <a :href="href" class="link" target="_blank">{{ linkText }}</a>.</span>
  </div>
</template>
