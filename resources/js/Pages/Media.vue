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
import MediaFolderSidebar from '@/Components/Media/MediaFolderSidebar.vue'
import SidebarToggleBar from '@/Components/Sidebar/SidebarToggleBar.vue'
import FolderIcon from '@/Icons/FolderMini.vue'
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

const isLibrary = computed(() => sources.uploads === source.value)

const isFolderSidebarOpen = ref(false)

const sourceParams = computed(() => {
  if (!isLibrary.value) {
    return {}
  }

  return {
    stickyOffset: 'nav',
    mobileToolbarTarget: '#mediaLibraryMobileToolbar'
  }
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

    <div class="grow flex flex-col md:flex-row w-full mx-auto">
      <SidebarToggleBar v-if="isLibrary" v-model="isFolderSidebarOpen" label="Home">
        <template #icon>
          <FolderIcon />
        </template>

        <div id="mediaLibraryMobileToolbar" class="w-full" />
      </SidebarToggleBar>

      <div
        v-if="isLibrary"
        class="shrink-0 md:block md:w-secondary-sidebar bg-canvas border-b md:border-b-0 md:border-r border-border"
        :class="{ hidden: !isFolderSidebarOpen }"
      >
        <div
          class="md:sticky md:top-nav flex flex-col gap-xs max-h-[60vh] md:max-h-[calc(100vh-var(--spacing-nav)*2)] py-xs"
        >
          <nav class="mt-xs flex flex-col gap-m min-h-0 overflow-y-auto px-base">
            <MediaFolderSidebar />
          </nav>
        </div>
      </div>

      <div class="flex-1 min-w-0 flex flex-col p-base">
        <component :is="source" v-bind="sourceParams" ref="sourceProperties" :columns="5" />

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
