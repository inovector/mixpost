<script setup>
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import usePostVersions from '@/Composables/usePostVersions'
import useMedia from '@/Composables/useMedia'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Tabs from '@/Components/Navigation/Tabs.vue'
import Tab from '@/Components/Navigation/Tab.vue'
import MediaUploads from '@/Components/Media/MediaUploads.vue'
import MediaStock from '@/Components/Media/MediaStock.vue'
import MediaGifs from '@/Components/Media/MediaGifs.vue'
import SelectableBar from '@/Components/DataDisplay/SelectableBar.vue'
import PureDangerButton from '@/Components/Button/PureDangerButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import TrashIcon from '@/Icons/TrashMini.vue'
import PlusIcon from '@/Icons/PlusMini.vue'

const { activeTab, tabs, isDownloading, isDeleting, downloadExternal, deletePermanently } =
  useMedia()

const sources = {
  uploads: MediaUploads,
  stock: MediaStock,
  gifs: MediaGifs
}

const sourceProperties = ref()

const source = computed(() => {
  return sources[activeTab.value]
})

const selectedItems = computed(() => {
  return sourceProperties.value ? sourceProperties.value.selected : []
})

const deselectAll = () => {
  sourceProperties.value.deselectAll()
}

const use = () => {
  const toDownload = activeTab.value !== 'uploads'

  if (toDownload) {
    downloadExternal(
      selectedItems.value.map(item => {
        const { id, url, download_data } = item
        return { id, url, download_data }
      }),
      response => {
        createPost(response.data)
      }
    )
  }

  if (!toDownload) {
    createPost(selectedItems.value)
  }
}

const { versionContentObject } = usePostVersions()

const createPost = media => {
  router.post(route('mixpost.posts.store'), {
    versions: [
      {
        account_id: 0,
        is_original: true,
        content: [versionContentObject('', media.map(item => item.id))]
      }
    ]
  })
}

const confirmationDeletion = ref(false)

const deleteSelectedItems = () => {
  const items = selectedItems.value.map(item => item.id)

  deletePermanently(items, () => {
    deselectAll()
    sourceProperties.value.removeItems(items)
    confirmationDeletion.value = false
  })
}
</script>
<template>
  <Head title="Media Library" />

  <div class="grow flex flex-col w-full mx-auto">
    <PageHeader title="Media Library" />

    <div
      class="sticky top-0 z-10 px-base h-nav flex items-center bg-container-neutral-solid border-b border-border inset-shadow-highlight"
    >
      <div class="min-w-0 self-stretch flex items-center">
        <Tabs class="h-full">
          <template v-for="(tabName, tabKey) in tabs" :key="tabKey">
            <Tab :active="activeTab === tabKey" @click="activeTab = tabKey">{{ tabName }}</Tab>
          </template>
        </Tabs>
      </div>
    </div>

    <div class="flex-1 min-w-0 flex flex-col p-base">
      <component :is="source" ref="sourceProperties" :columns="5" />

      <SelectableBar :count="selectedItems.length" @close="deselectAll()">
        <TertiaryButton
          :is-loading="isDownloading"
          :disabled="isDownloading"
          class="mr-s"
          size="xs"
          @click="use"
        >
          <template #icon>
            <PlusIcon />
          </template>
          New post
        </TertiaryButton>

        <template v-if="activeTab === 'uploads'">
          <PureDangerButton v-tooltip="'Delete'" @click="confirmationDeletion = true">
            <TrashIcon />
          </PureDangerButton>
        </template>
      </SelectableBar>
    </div>
  </div>

  <ConfirmationModal
    :show="confirmationDeletion"
    variant="danger"
    @close="confirmationDeletion = false"
  >
    <template #header>Delete media</template>
    <template #body>Are you sure you want to delete selected media items?</template>
    <template #footer>
      <TertiaryButton @click="confirmationDeletion = false">Cancel</TertiaryButton>
      <DangerButton :is-loading="isDeleting" :disabled="isDeleting" @click="deleteSelectedItems">
        Delete
      </DangerButton>
    </template>
  </ConfirmationModal>
</template>
