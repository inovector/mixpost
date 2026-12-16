<script setup>
import UpgradePro from '@/Components/Pro/UpgradePro.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import FolderPlusIcon from '@/Icons/FolderPlus.vue'
import HomeIcon from '@/Icons/Home.vue'
import StarIcon from '@/Icons/Star.vue'
import ClockIcon from '@/Icons/Clock.vue'

// Lite has one place for every file. The views and folders Mixpost Pro adds are listed so they are
// known to exist, and each opens what unlocks them.
const proViews = [
  { key: 'favorites', label: 'Favorites', icon: StarIcon },
  { key: 'recents', label: 'Recents', icon: ClockIcon }
]
</script>
<template>
  <div class="w-full">
    <MenuGroupBody>
      <MenuItem :active="true">
        <template #icon>
          <HomeIcon class="!w-4 !h-4" />
        </template>
        Home
      </MenuItem>

      <UpgradePro v-for="view in proViews" :key="view.key" :placement="`media_${view.key}`">
        <template #trigger>
          <MenuItem class="w-full">
            <template #icon>
              <component :is="view.icon" class="!w-4 !h-4" />
            </template>
            <span class="inline-flex items-center gap-xs text-fg-neutral-secondary">
              {{ view.label }}
              <ProLabel :with-title="false" padding-class="p-[1px]" />
            </span>
          </MenuItem>
        </template>
      </UpgradePro>
    </MenuGroupBody>

    <div class="mt-base mb-s flex items-center gap-xs">
      <MenuGroupHeader class="flex-1 inline-flex items-center gap-xs">
        Folders
        <ProLabel :with-title="false" padding-class="p-[1px]" />
      </MenuGroupHeader>

      <UpgradePro placement="media_new_folder">
        <template #trigger>
          <PureButton
            v-tooltip="'New folder'"
            class="shrink-0 w-6 h-6 flex items-center justify-center rounded-default hover:bg-container-neutral"
          >
            <template #icon>
              <FolderPlusIcon class="!w-4 !h-4 text-fg-neutral-secondary" />
            </template>
          </PureButton>
        </template>
      </UpgradePro>
    </div>

    <p class="text-sm text-fg-neutral-secondary">Organize your files into folders with Mixpost Pro.</p>
  </div>
</template>
