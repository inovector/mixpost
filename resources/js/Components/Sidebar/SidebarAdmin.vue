<script setup>
import SidebarLogoBack from '@/Components/Sidebar/SidebarLogoBack.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import Slash from '@/Icons/Slash.vue'
import ServerStackIcon from '@/Icons/ServerStack.vue'
import CogIcon from '@/Icons/Cog.vue'
import InformationCircleIcon from '@/Icons/InformationCircle.vue'
import DocumentIcon from '@/Icons/Document.vue'
import QueueListIcon from '@/Icons/QueueList.vue'
import ProStar from '@/Icons/ProStar.vue'
</script>
<template>
  <div class="group/sidebar w-full h-full flex flex-col border-r border-border">
    <div class="w-full h-nav shrink-0 flex items-center gap-xs px-base border-b border-border">
      <SidebarLogoBack />

      <Slash class="size-4! shrink-0 text-fg-neutral-secondary" />

      <span class="min-w-0 truncate font-semibold text-xs">Admin Console</span>
    </div>

    <div class="flex-1 min-h-0 flex flex-col overflow-y-auto px-base py-xs">
      <MenuGroupHeader class="mt-xs mb-s">Configuration</MenuGroupHeader>
      <MenuGroupBody>
        <MenuItem :url="route('mixpost.services.index')" :active="$page.component === 'Services'">
          <template #icon>
            <ServerStackIcon />
          </template>
          Services
        </MenuItem>
        <MenuItem :url="route('mixpost.settings.index')" :active="$page.component === 'Settings'">
          <template #icon>
            <CogIcon />
          </template>
          Settings
        </MenuItem>
      </MenuGroupBody>

      <MenuGroupHeader class="mt-base mb-s">System</MenuGroupHeader>
      <MenuGroupBody>
        <MenuItem
          v-if="$page.props.app.horizon_path"
          :url="`/${$page.props.app.horizon_path}/dashboard`"
          :external="true"
          external-target="_blank"
        >
          <template #icon>
            <QueueListIcon />
          </template>
          Laravel Horizon
        </MenuItem>
        <MenuItem
          :url="route('mixpost.system.status')"
          :active="$page.component === 'System/Status'"
        >
          <template #icon>
            <InformationCircleIcon />
          </template>
          Status
        </MenuItem>
        <MenuItem
          :url="route('mixpost.system.logs.index')"
          :active="$page.component === 'System/Logs'"
        >
          <template #icon>
            <DocumentIcon />
          </template>
          Logs
        </MenuItem>
        <MenuItem :url="route('mixpost.upgrade')" :active="$page.component === 'Upgrade'">
          <template #icon>
            <ProStar class="text-primary-500" />
          </template>
          Upgrade to Pro
        </MenuItem>
      </MenuGroupBody>
    </div>
  </div>
</template>
