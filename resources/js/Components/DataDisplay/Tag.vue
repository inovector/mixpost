<script setup>
import { computed, nextTick, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import useNotifications from '@/Composables/useNotifications'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import Preloader from '@/Components/Util/Preloader.vue'
import TriggerColorPicker from '@/Components/Util/TriggerColorPicker.vue'
import EllipsisHorizontalIcon from '@/Icons/EllipsisHorizontalMini.vue'
import XIcon from '@/Icons/XMarkMini.vue'
import PencilSquareIcon from '@/Icons/PencilSquareMini.vue'
import SwatchIcon from '@/Icons/SwatchMini.vue'
import TrashIcon from '@/Icons/TrashMini.vue'

defineEmits(['remove'])

const props = defineProps({
  item: {
    type: Object,
    required: true
  },
  removable: {
    type: Boolean,
    default: true
  },
  editable: {
    type: Boolean,
    default: true
  },
  // `md` stands as tall as a small button, for a row where the chips sit beside one.
  size: {
    type: String,
    default: 'sm'
  }
})

const { notify } = useNotifications()

const sizeClasses = {
  sm: 'py-px px-2',
  md: 'h-8 px-2.5'
}

const badgeClass = computed(() => [
  'relative flex items-center gap-2 min-w-[48px] text-sm font-medium border border-border rounded-chip overflow-hidden',
  sizeClasses[props.size] || sizeClasses.sm
])
const dotClass = 'size-2.5 shrink-0 rounded-full'

// 24px targets, pulled back into the chip's padding so they do not make it taller. The focus ring is
// drawn inside, as the chip clips anything outside its corners.
const actionClass =
  'size-6 -my-0.5 inline-flex items-center justify-center rounded-square opacity-75 hover:opacity-100 focus:outline-hidden focus-visible:opacity-100 focus-visible:inset-ring-2 focus-visible:inset-ring-primary-500'

// Rename
const rename = ref(false)
const renameRef = ref(null)
const renameText = ref('')
const isRenaming = ref(false)

const openRename = () => {
  rename.value = true
  renameText.value = props.item.name

  nextTick(() => {
    renameRef.value.focus()
  })
}

const closeRename = () => {
  rename.value = false
  renameText.value = ''
}

// Leaving the field keeps what was typed, the way Enter does; only Escape throws it away. A blank
// name, or a save already on its way, is left alone.
const renameTag = () => {
  if (isRenaming.value || !rename.value) {
    return
  }

  if (!renameText.value.trim() || props.item.name === renameText.value) {
    closeRename()
    return
  }

  router.put(
    route('mixpost.tags.update', { tag: props.item.uuid }),
    {
      action: 'name',
      name: renameText.value
    },
    {
      onStart() {
        isRenaming.value = true
      },
      onFinish() {
        isRenaming.value = false
        closeRename()
      }
    }
  )
}

// Change color
const colorPicker = ref(null)
const isColorChanging = ref(false)

const changeTagColor = hexColor => {
  router.put(
    route('mixpost.tags.update', { tag: props.item.uuid }),
    {
      action: 'color',
      hex_color: hexColor
    },
    {
      onStart() {
        isColorChanging.value = true
      },
      onFinish() {
        isColorChanging.value = false
        colorPicker.value.close()
      }
    }
  )
}

// Delete
const confirmationTagDeletion = ref(false)
const isDeleting = ref(false)

const deleteTag = () => {
  router.delete(
    route('mixpost.tags.delete', { tag: props.item.uuid }),
    {
      onStart() {
        isDeleting.value = true
      },
      onSuccess() {
        confirmationTagDeletion.value = false
        notify('success', 'Label deleted')
      },
      onFinish() {
        isDeleting.value = false
      }
    }
  )
}
</script>
<template>
  <div>
    <div :class="badgeClass" class="group">
      <Preloader v-if="isRenaming" size="sm" :opacity="50" />

      <span :style="{ backgroundColor: item.hex_color }" :class="dotClass"></span>

      <div v-if="!rename" class="min-w-0 truncate">
        {{ item.name }}
      </div>

      <div v-if="rename" class="relative">
        <input
          ref="renameRef"
          v-model="renameText"
          aria-label="Rename"
          class="p-0 w-auto outline-hidden focus:outline-0 focus:outline-hidden border-none bg-transparent"
          @keydown.enter.prevent="renameTag"
          @keydown.esc.prevent="closeRename"
          @blur="renameTag"
        />
      </div>

      <!-- After the name, never over it. Hidden until the chip is hovered or holds the focus, so a
           list of labels stays quiet; a touch screen has no hover, so there they always show. -->
      <div
        v-if="removable || editable"
        class="tag-actions shrink-0 flex items-center -ms-1.5 -me-1 opacity-0 group-hover:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100 transition-opacity ease-in-out duration-200"
      >
        <template v-if="editable">
          <Dropdown width-classes="w-48" class="flex">
            <template #trigger>
              <button type="button" aria-label="More actions" :class="actionClass">
                <EllipsisHorizontalIcon class="size-5!" />
              </button>
            </template>

            <template #content>
              <DropdownItem as="button" @click="openRename">
                <template #icon>
                  <PencilSquareIcon />
                </template>
                Rename
              </DropdownItem>

              <DropdownItem as="button" @click="colorPicker.open()">
                <template #icon>
                  <SwatchIcon />
                </template>
                Change color
              </DropdownItem>

              <DropdownItem as="button" @click="confirmationTagDeletion = true">
                <template #icon>
                  <TrashIcon class="text-fg-danger" />
                </template>
                Delete
              </DropdownItem>
            </template>
          </Dropdown>
        </template>

        <button
          v-if="removable"
          type="button"
          :aria-label="`Remove ${item.name}`"
          :class="actionClass"
          @click="$emit('remove')"
        >
          <XIcon class="size-5!" />
        </button>
      </div>
    </div>

    <template v-if="editable">
      <TriggerColorPicker
        ref="colorPicker"
        :color="item.hex_color"
        title="Change label color"
        confirm-label="Save changes"
        :is-loading="isColorChanging"
        :close-on-update="false"
        @update="changeTagColor"
      >
        <template #preview="{ color }">
          <div :class="badgeClass" class="w-fit">
            <span :style="{ backgroundColor: color }" :class="dotClass"></span>
            <div>{{ item.name }}</div>
          </div>
        </template>
      </TriggerColorPicker>
      <ConfirmationModal
        :show="confirmationTagDeletion"
        variant="danger"
        @close="confirmationTagDeletion = false"
      >
        <template #header>
          Delete label
        </template>
        <template #body>
          {{ `Are you sure you want to delete the ${item.name} label from everywhere?` }}
        </template>
        <template #footer>
          <TertiaryButton :disabled="isDeleting" @click="confirmationTagDeletion = false">
            Cancel
          </TertiaryButton>
          <DangerButton :is-loading="isDeleting" :disabled="isDeleting" @click="deleteTag">
            Delete
          </DangerButton>
        </template>
      </ConfirmationModal>
    </template>
  </div>
</template>
