<script setup>
import { ref } from 'vue'
import Draggable from 'vuedraggable'
import usePost from '@/Composables/usePost'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import AddMedia from '@/Components/Media/AddMedia.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import VideoSolidIcon from '@/Icons/VideoSolid.vue'
import XMarkMini from '@/Icons/XMarkMini.vue'
import PlusMini from '@/Icons/PlusMini.vue'
import TrashMini from '@/Icons/TrashMini.vue'

// One chip for every control that sits on top of an image, so none of them depend on what is
// underneath to stay readable.
const OVERLAY_CHIP =
  'w-6 h-6 !flex items-center justify-center rounded-default bg-black/60 hover:bg-black/80'

const props = defineProps({
  media: {
    type: Array,
    required: true
  }
})

const emit = defineEmits(['insert'])

const { editAllowed } = usePost()

const showView = ref(false)
const openedItem = ref({})

const isGif = item => item.mime_type === 'image/gif'

const open = item => {
  openedItem.value = item
  showView.value = true
}

const close = () => {
  showView.value = false
  openedItem.value = {}
}

const remove = id => {
  const index = props.media.findIndex(item => item.id === id)

  if (index > -1) {
    props.media.splice(index, 1)
  }

  close()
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
    <template #item="{ element }">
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
            @click="open(element)"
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

  <DialogModal :show="showView" @close="close">
    <template #header>View Media</template>

    <template #body>
      <figcaption class="mb-xs text-sm text-fg-neutral-secondary">{{ openedItem.name }}</figcaption>

      <video v-if="openedItem.is_video" class="w-auto h-full rounded-default" controls>
        <source :src="openedItem.url" :type="openedItem.mime_type" />
        Your browser does not support the video tag.
      </video>

      <img v-else :src="openedItem.url" alt="Image" class="rounded-default" />
    </template>

    <template #footer>
      <TertiaryButton @click="close">Close</TertiaryButton>
      <DangerButton v-if="editAllowed" size="md" @click="remove(openedItem.id)">
        <template #icon>
          <TrashMini />
        </template>
        Remove
      </DangerButton>
    </template>
  </DialogModal>
</template>
