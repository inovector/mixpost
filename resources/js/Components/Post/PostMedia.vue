<script setup>
import { ref } from 'vue'
import Draggable from 'vuedraggable'
import usePost from '@/Composables/usePost'
import MediaPreview from '@/Components/Media/MediaPreview.vue'
import AddMedia from '@/Components/Media/AddMedia.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import VideoSolidIcon from '@/Icons/VideoSolid.vue'
import XMarkMini from '@/Icons/XMarkMini.vue'
import PlusMini from '@/Icons/PlusMini.vue'
import { OVERLAY_CHIP } from '@/Constants/MediaOverlay'

const props = defineProps({
  media: {
    type: Array,
    required: true
  }
})

const emit = defineEmits(['insert'])

const { editAllowed } = usePost()

const previewIndex = ref(null)

const isGif = item => item.mime_type === 'image/gif'

const remove = id => {
  const index = props.media.findIndex(item => item.id === id)

  if (index > -1) {
    props.media.splice(index, 1)
  }
}
</script>
<template>
  <Draggable
    v-if="editAllowed || media.length"
    :list="media"
    :disabled="!editAllowed"
    v-bind="{
      animation: 200,
      group: 'media',
      ghostClass: 'opacity-40'
    }"
    item-key="id"
    class="mt-xs flex flex-wrap gap-xs"
  >
    <template #item="{ element, index }">
      <div class="group relative shrink-0 size-18.5">
        <img
          :src="element.thumb_url"
          :alt="element.name"
          loading="lazy"
          class="size-full object-cover bg-container-neutral rounded-square"
        />

        <!-- An inset edge, so a white image does not melt into the editor behind it. -->
        <span
          class="pointer-events-none absolute inset-0 ring-1 ring-inset ring-border rounded-square"
        />

        <Badge
          v-if="element.is_video || isGif(element)"
          variant="dark"
          size="sm"
          class="pointer-events-none absolute top-xxs start-xxs font-medium"
        >
          <VideoSolidIcon v-if="element.is_video" class="!w-3.5 !h-3.5" />
          <span v-else>GIF</span>
        </Badge>

        <div class="absolute inset-0 flex">
          <PureButton
            aria-label="Preview"
            class="grow cursor-pointer rounded-square!"
            @click="previewIndex = index"
          />
        </div>

        <div v-if="editAllowed" class="absolute top-xxs end-xxs">
          <PureButton
            v-tooltip="'Remove'"
            :class="[OVERLAY_CHIP, 'group-visible']"
            @click="remove(element.id)"
          >
            <template #icon>
              <XMarkMini class="!w-4 !h-4 text-white" />
            </template>
          </PureButton>
        </div>
      </div>
    </template>

    <template v-if="editAllowed" #footer>
      <AddMedia @insert="emit('insert', $event)">
        <PureButton
          v-tooltip="'Add media'"
          class="size-18.5 !flex justify-center bg-container-neutral-strong hover:bg-container-neutral-stronger cursor-pointer rounded-square!"
        >
          <template #icon>
            <PlusMini />
          </template>
        </PureButton>
      </AddMedia>
    </template>
  </Draggable>

  <MediaPreview
    :show="previewIndex !== null"
    :items="media"
    :start-index="previewIndex ?? 0"
    @close="previewIndex = null"
  />
</template>
