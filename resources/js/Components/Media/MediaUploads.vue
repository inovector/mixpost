<script setup>
import { onMounted } from 'vue'
import useMedia from '@/Composables/useMedia'
import UploadMedia from '@/Components/Media/UploadMedia.vue'
import MediaSelectable from '@/Components/Media/MediaSelectable.vue'
import MediaFile from '@/Components/Media/MediaFile.vue'
import Masonry from '@/Components/Layout/Masonry.vue'
import NoResult from '@/Components/Util/NoResult.vue'

const props = defineProps({
  columns: {
    type: Number,
    default: 3
  }
})

const {
  items,
  isLoaded,
  endlessPagination,
  selected,
  toggleSelect,
  deselectAll,
  removeItems,
  isSelected,
  createObserver
} = useMedia()

onMounted(() => {
  createObserver()
})

defineExpose({ selected, deselectAll, removeItems })
</script>
<template>
  <UploadMedia
    :max-selection="4"
    :combines-mime-types="''"
    :selected="selected"
    :toggle-select="toggleSelect"
    :is-selected="isSelected"
    :columns="columns"
  />

  <div class="mt-base">
    <Masonry v-if="items.length" :items="items" :columns="columns">
      <template #default="{ item }">
        <MediaSelectable
          v-if="item"
          :active="isSelected(item)"
          :has-selection="selected.length > 0"
          @click="toggleSelect(item)"
        >
          <MediaFile :media="item" />
        </MediaSelectable>
      </template>
    </Masonry>

    <NoResult v-else-if="isLoaded">No files found</NoResult>

    <div ref="endlessPagination" class="-z-10 w-full" />
  </div>
</template>
