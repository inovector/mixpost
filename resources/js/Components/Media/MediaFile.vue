<script setup>
import { computed, ref } from 'vue'
import axios from 'axios'
import useNotifications from '@/Composables/useNotifications'
import ExclamationCircleIcon from '@/Icons/ExclamationCircle.vue'
import VideoSolidIcon from '@/Icons/VideoSolid.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import MediaPreview from '@/Components/Media/MediaPreview.vue'
import MagnifyingGlass from '@/Icons/MagnifyingGlassMini.vue'
import PlayIcon from '@/Icons/PlayMini.vue'
import { OVERLAY_CHIP } from '@/Constants/MediaOverlay'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import MenuDelimiter from '@/Components/Sidebar/MenuDelimiter.vue'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import Input from '@/Components/Form/Input.vue'
import Error from '@/Components/Form/Error.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import EllipsisVertical from '@/Icons/EllipsisVerticalMini.vue'
import PencilSquare from '@/Icons/PencilSquareMini.vue'
import TrashIcon from '@/Icons/TrashMini.vue'

const props = defineProps({
  media: {
    type: Object,
    required: true
  },
  imgHeight: {
    type: String,
    default: 'full'
  },
  imgWidthFull: {
    type: Boolean,
    default: true
  },
  imgSquare: {
    type: Boolean,
    default: false
  },
  showCaption: {
    type: Boolean,
    default: true
  },
  zoomable: {
    type: Boolean,
    default: true
  },
  // Rename and delete, for a file of the user's own library.
  showMenu: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update', 'remove'])

const { notify } = useNotifications()

// The caption is what separates the two shapes this component takes: a library card, wide enough
// to carry a line of metadata, and a bare thumbnail embedded in a post.
const isCard = computed(() => props.showCaption)

const hasError = computed(() => Object.prototype.hasOwnProperty.call(props.media, 'error'))

const imgHeightClass = computed(() => {
  return {
    full: 'h-full',
    sm: 'h-20',
    xs: 'h-12'
  }[props.imgHeight]
})

const imgSquareClass = computed(() => {
  return {
    full: 'w-full h-full',
    sm: 'w-20 h-20',
    xs: 'w-10 h-10'
  }[props.imgHeight]
})

const imgClasses = computed(() => {
  if (props.imgSquare) {
    return [
      imgSquareClass.value,
      'aspect-square rounded-square object-cover object-center bg-surface'
    ]
  }

  return [imgHeightClass.value, 'rounded-default', { 'w-full': props.imgWidthFull }]
})

const isGif = computed(() => props.media.mime_type === 'image/gif')

const showTypeBadge = computed(
  () => isCard.value && !!props.media.thumb_url && (props.media.is_video || isGif.value)
)

const canPreview = computed(
  () => props.zoomable && !hasError.value && !!(props.media.thumb_url || props.media.url)
)

const showPreview = ref(false)

const hasMenu = computed(() => isCard.value && props.showMenu && !hasError.value)

const hasToolbar = computed(() => isCard.value && (canPreview.value || hasMenu.value))

// Rename
const showRenameForm = ref(false)
const renameName = ref('')
const renameError = ref('')
const isRenaming = ref(false)

const openRenameForm = () => {
  renameName.value = props.media.name
  renameError.value = ''
  showRenameForm.value = true
}

const closeRenameForm = () => {
  showRenameForm.value = false
}

const updateName = () => {
  if (isRenaming.value || !renameName.value.trim()) {
    return
  }

  isRenaming.value = true
  renameError.value = ''

  axios
    .put(route('mixpost.media.update', { media: props.media.id }), { name: renameName.value })
    .then(response => {
      emit('update', { ...props.media, name: response.data.name })
      closeRenameForm()
    })
    .catch(error => {
      renameError.value = error.response?.data?.errors?.name?.[0] || ''

      if (!renameError.value) {
        notify('error', 'Error renaming media. Try again!')
      }
    })
    .finally(() => {
      isRenaming.value = false
    })
}

// Delete
const showDeleteConfirm = ref(false)
const isDeleting = ref(false)

const deleteMedia = () => {
  isDeleting.value = true

  axios
    .delete(route('mixpost.media.delete'), { data: { items: [props.media.id] } })
    .then(() => {
      showDeleteConfirm.value = false
      emit('remove')
    })
    .catch(() => {
      notify('error', 'Error deleting media. Try again!')
    })
    .finally(() => {
      isDeleting.value = false
    })
}
</script>
<template>
  <!-- Isolated so anything layered inside ranks within the card only. -->
  <figure
    :class="{
      'border border-border rounded-default p-xs bg-container-neutral transition-shadow hover:shadow-card':
        showCaption
    }"
    class="group relative isolate"
  >
    <slot />
    <div class="relative flex rounded-default" :class="{ 'border border-fg-error p-m': hasError }">
      <!-- A thumbnail too small for a caption keeps saying what it is from its corner; on a card
           the same thing is said at the bottom. -->
      <span v-if="!isCard && media.is_video" class="absolute top-0 start-0 mt-1 ms-1">
        <VideoSolidIcon class="w-4! h-4! text-white" />
      </span>

      <div v-if="hasError" class="text-center">
        <ExclamationCircleIcon class="w-8 h-8 mx-auto text-fg-error" />
        <div class="mt-xs">{{ media.name }}</div>
        <div class="mt-xs text-fg-error">
          {{ media.error ? media.error : 'Error uploading media.' }}
        </div>
      </div>

      <img
        v-if="media.thumb_url"
        :src="media.thumb_url"
        :alt="media.name"
        loading="lazy"
        :class="imgClasses"
      />

      <div v-if="showTypeBadge" class="absolute bottom-xs start-xs flex items-center gap-xxs">
        <Badge variant="dark" size="sm" class="font-medium">
          <VideoSolidIcon v-if="media.is_video" class="w-3.5! h-3.5!" />
          <span v-else>GIF</span>
        </Badge>
      </div>

      <!-- Top end: everything you can do to the file. -->
      <div v-if="hasToolbar" class="absolute top-xs end-xs z-10 flex items-center gap-xxs">
        <PureButton
          v-if="canPreview"
          v-tooltip="'Preview'"
          aria-label="Preview"
          :class="[OVERLAY_CHIP, 'group-visible']"
          @click.stop="showPreview = true"
        >
          <template #icon>
            <PlayIcon v-if="media.is_video" class="w-4! h-4! text-white" />
            <MagnifyingGlass v-else class="w-4! h-4! text-white" />
          </template>
        </PureButton>

        <Dropdown v-if="hasMenu" width-classes="w-auto" placement="bottom-end">
          <template #trigger="{ shown }">
            <PureButton
              aria-label="More actions"
              :class="[OVERLAY_CHIP, { 'group-visible': !shown }]"
              @click.stop
            >
              <template #icon>
                <EllipsisVertical class="w-4! h-4! text-white" />
              </template>
            </PureButton>
          </template>
          <template #content>
            <DropdownItem as="button" @click="openRenameForm">
              <template #icon>
                <PencilSquare />
              </template>
              Rename
            </DropdownItem>

            <MenuDelimiter />

            <DropdownItem as="button" @click="showDeleteConfirm = true">
              <template #icon>
                <TrashIcon class="text-fg-danger" />
              </template>
              Delete
            </DropdownItem>
          </template>
        </Dropdown>
      </div>

      <!-- A thumbnail too small for a toolbar keeps its preview in the corner. -->
      <PureButton
        v-if="!isCard && canPreview"
        v-tooltip="'Preview'"
        aria-label="Preview"
        :class="[OVERLAY_CHIP, 'group-visible absolute bottom-xxs end-xxs']"
        @click.stop="showPreview = true"
      >
        <template #icon>
          <PlayIcon v-if="media.is_video" class="w-3.5! h-3.5! text-white" />
          <MagnifyingGlass v-else class="w-3.5! h-3.5! text-white" />
        </template>
      </PureButton>
    </div>

    <figcaption v-if="showCaption" class="mt-xs min-w-0">
      <p :title="media.name" class="truncate text-sm text-fg-neutral-primary">{{ media.name }}</p>
      <slot name="credit" />
    </figcaption>
  </figure>

  <MediaPreview v-if="zoomable" :show="showPreview" :media="media" @close="showPreview = false" />

  <template v-if="hasMenu">
    <DialogModal :show="showRenameForm" max-width="md" z-index-class="z-50" @close="closeRenameForm">
      <template #header>Rename</template>
      <template #body>
        <label for="media-name" class="block mb-xs text-sm font-medium">Name</label>
        <Input
          id="media-name"
          v-model="renameName"
          type="text"
          :error="!!renameError"
          autofocus
          class="w-full"
          @keydown.enter="updateName"
        />
        <Error :message="renameError" />
      </template>
      <template #footer>
        <TertiaryButton class="mr-xs" @click="closeRenameForm">Cancel</TertiaryButton>
        <PrimaryButton
          :is-loading="isRenaming"
          :disabled="isRenaming || !renameName.trim()"
          @click="updateName"
        >
          Save
        </PrimaryButton>
      </template>
    </DialogModal>

    <ConfirmationModal
      :show="showDeleteConfirm"
      variant="danger"
      z-index-class="z-50"
      @close="showDeleteConfirm = false"
    >
      <template #header>Delete media</template>
      <template #body>Are you sure you want to delete this file?</template>
      <template #footer>
        <TertiaryButton class="mr-xs" @click="showDeleteConfirm = false">Cancel</TertiaryButton>
        <DangerButton :is-loading="isDeleting" :disabled="isDeleting" @click="deleteMedia">
          Delete
        </DangerButton>
      </template>
    </ConfirmationModal>
  </template>
</template>
