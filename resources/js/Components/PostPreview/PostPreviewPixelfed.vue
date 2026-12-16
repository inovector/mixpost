<script setup>
import { computed } from 'vue'
import useEditor from '@/Composables/useEditor'
import Panel from '@/Components/Surface/Panel.vue'
import Gallery from '@/Components/ProviderGallery/Pixelfed/PixelfedGallery.vue'
import EditorReadOnly from '@/Components/Package/EditorReadOnly.vue'

const props = defineProps({
  // Pixelfed shows the username only; `name` stays a prop so it is not passed down as an attribute.
  name: {
    required: true,
    type: String
  },
  username: {
    required: true,
    type: [String, null]
  },
  image: {
    required: true,
    type: [String, null]
  },
  content: {
    required: true,
    type: Array
  }
})

const { isDocEmpty } = useEditor()

const mainContent = computed(() => props.content[0])
</script>
<template>
  <Panel minified class="relative text-sm overflow-hidden">
    <header class="flex items-center px-s py-xs">
      <span class="inline-flex justify-center items-center shrink-0 w-8 h-8 rounded-full overflow-hidden mr-s">
        <img :src="image" class="object-cover w-full h-full" alt="" />
      </span>
      <div class="leading-tight">
        <div class="font-semibold text-xs">{{ username }}</div>
        <div class="text-fg-neutral-secondary text-xs">19h</div>
      </div>
    </header>

    <Gallery :media="mainContent.media" />

    <div
      v-if="!mainContent.media.length"
      class="flex items-center justify-center h-[308.25px] bg-container-neutral text-fg-neutral-secondary text-xs"
    >
      Add a photo or a video
    </div>

    <div v-if="!isDocEmpty(mainContent.body)" class="px-s py-s">
      <EditorReadOnly :value="mainContent.body" class="text-xs" />
    </div>
  </Panel>
</template>
