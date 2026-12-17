<script setup>
import { computed, inject, ref } from 'vue'
import uniqBy from 'lodash/uniqBy'
import { convertTime24to12 } from '@/helpers'
import useSettings from '@/Composables/useSettings'
import usePostVersions from '@/Composables/usePostVersions'
import ProviderIcon from '@/Components/Account/ProviderIcon.vue'
import PostStatus from '@/Components/Post/PostStatus.vue'
import MediaFile from '@/Components/Media/MediaFile.vue'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import PostItemActions from '@/Components/Post/PostItemActions.vue'
import PostPreviewProviders from '@/Components/Post/PostPreviewProviders.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import ClockIcon from '@/Icons/Clock.vue'

defineOptions({ inheritAttrs: false })

const props = defineProps({
  item: {
    type: Object,
    required: true
  }
})

const calendarFilter = inject('calendarFilter')
const { canDrag, isDragged, startDrag, endDrag } = inject('calendarDragDrop')

const { timeFormat } = useSettings()
const { getOriginalVersion, getAccountVersion } = usePostVersions()

const content = computed(() => {
  if (!props.item.versions.length) {
    return {
      excerpt: '',
      media: null,
      media_count: 0
    }
  }

  let accounts = props.item.accounts

  if (calendarFilter.value.accounts.length) {
    accounts = accounts.filter(account => calendarFilter.value.accounts.includes(account.id))
  }

  const accountVersions = accounts.map(account => {
    const accountVersion = getAccountVersion(props.item.versions, account.id)

    return accountVersion
      ? accountVersion.content[0]
      : getOriginalVersion(props.item.versions).content[0]
  })

  const record = accountVersions.length ? accountVersions[0] : props.item.versions[0].content[0]
  const media = record.media || []

  return {
    excerpt: record.excerpt,
    media: media.length ? media[0] : null,
    media_count: media.length
  }
})

const isDraggable = computed(() => canDrag(props.item))

// A draft with nothing in it still holds its slot, and a blank card reads as a broken one.
const isEmpty = computed(() => !content.value.excerpt?.trim() && !content.value.media)

const accounts = computed(() => {
  return uniqBy(props.item.accounts, 'provider')
})

const time = computed(() => {
  if (timeFormat === 12) {
    return convertTime24to12(props.item.scheduled_at.time)
  }

  return props.item.scheduled_at.time
})

const preview = ref(false)

const openPreview = () => {
  preview.value = true
}

const closePreview = () => {
  preview.value = false
}
</script>
<template>
  <div
    v-bind="$attrs"
    :draggable="isDraggable"
    :class="{
      'cursor-grab active:cursor-grabbing': isDraggable,
      'cursor-pointer': !isDraggable,
      'opacity-40': isDragged(item)
    }"
    class="w-full relative flex rounded-default overflow-hidden bg-surface shadow-card border border-border hover:border-primary-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500 transition-colors ease-in-out duration-200"
    role="button"
    tabindex="0"
    @click="openPreview"
    @keydown.enter="openPreview"
    @keydown.space.prevent="openPreview"
    @dragstart="startDrag($event, item)"
    @dragend="endDrag"
  >
    <div v-if="item.tags.length" class="shrink-0 flex flex-col gap-px p-[2px]">
      <div
        v-for="tag in item.tags"
        :key="tag.id"
        class="w-[2px] flex-1"
        :style="{ backgroundColor: tag.hex_color }"
      />
    </div>

    <div class="min-w-0 w-full p-xs pl-s">
      <div class="flex items-start gap-xs">
        <div
          v-if="content.media"
          class="shrink-0 relative w-10 h-10 rounded-square"
          :class="{ 'me-[8px]': content.media_count > 1 }"
        >
          <template v-if="content.media_count > 1">
            <div
              class="absolute top-[8px] start-[8px] w-10 h-10 rounded-square bg-container-neutral-stronger"
            ></div>
            <div
              class="absolute top-[4px] start-[4px] w-10 h-10 rounded-square bg-pale-neutral"
            ></div>
          </template>

          <MediaFile
            :media="content.media"
            img-height="xs"
            :img-width-full="false"
            :img-square="true"
            :show-caption="false"
            :zoomable="false"
          />
        </div>

        <div class="hidden md:flex shrink-0 items-center gap-xs ms-auto">
          <PostStatus :value="item.status" :show-name="false" />
        </div>
      </div>

      <div
        class="text-left text-sm line-clamp-2 break-words"
        :class="{ 'text-fg-neutral-secondary italic': isEmpty, 'mt-xs': content.media }"
      >
        {{ isEmpty ? 'Empty post' : content.excerpt }}
      </div>

      <div v-if="accounts.length" class="flex flex-wrap gap-xs items-center mt-xs">
        <div v-for="account in accounts" :key="account.id">
          <ProviderIcon v-tooltip="account.name" :provider="account.provider" class="w-4! h-4!" />
        </div>
      </div>

      <div class="flex items-center text-fg-neutral-secondary mt-xs">
        <ClockIcon class="hidden md:block mr-xxs w-3.5! h-3.5!" />
        <span class="text-xs">{{ time }}</span>
      </div>
    </div>
  </div>

  <DialogModal :show="preview" :scrollable-body="true" @close="closePreview">
    <template #body>
      <PostStatus :value="item.status" class="mb-base" />

      <PostPreviewProviders v-if="preview" :accounts="item.accounts" :versions="item.versions" />
    </template>
    <template #footer>
      <template v-if="preview">
        <div class="mr-xs">
          <PostItemActions :item-id="item.id" />
        </div>
        <SecondaryButton @click="closePreview">Close</SecondaryButton>
      </template>
    </template>
  </DialogModal>
</template>
