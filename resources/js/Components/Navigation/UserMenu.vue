<script setup>
import useAuth from '@/Composables/useAuth'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import Avatar from '@/Components/DataDisplay/Avatar.vue'
import MenuDelimiter from '@/Components/Sidebar/MenuDelimiter.vue'
import CogIcon from '@/Icons/Cog6ToothMini.vue'
import BuildingOfficeIcon from '@/Icons/BuildingOfficeMini.vue'
import ArrowRightOnRectangleIcon from '@/Icons/ArrowRightOnRectangleMini.vue'
import ChevronUpDownIcon from '@/Icons/ChevronUpDownMini.vue'

const { user } = useAuth()
</script>
<template>
  <Dropdown width-classes="w-64" placement="bottom-end">
    <template #trigger>
      <button
        :aria-label="user.name"
        type="button"
        class="flex items-center gap-xs p-xs rounded-default hover:bg-container-neutral-strong focus:outline-hidden focus-visible:ring-3 focus-visible:ring-primary-200/50 transition-colors ease-in-out duration-200"
      >
        <ChevronUpDownIcon class="size-4! shrink-0 text-fg-neutral-secondary" />

        <Avatar :name="user.name" :src="user.avatar" class="shrink-0" />
      </button>
    </template>

    <template #content>
      <div class="flex items-center gap-s p-s">
        <Avatar :name="user.name" :src="user.avatar" size="sm" class="shrink-0" />

        <div class="min-w-0">
          <div :title="user.name" class="truncate font-medium">{{ user.name }}</div>
          <div :title="user.email" class="truncate text-sm text-fg-neutral-secondary">
            {{ user.email }}
          </div>
        </div>
      </div>

      <MenuDelimiter />

      <DropdownItem :href="route('mixpost.services.index')">
        <template #icon>
          <BuildingOfficeIcon />
        </template>
        Admin Console
      </DropdownItem>

      <DropdownItem :href="route('mixpost.profile.index')">
        <template #icon>
          <CogIcon />
        </template>
        My Settings
      </DropdownItem>

      <MenuDelimiter />

      <DropdownItem :href="route('mixpost.logout')" link-as="button" link-method="post">
        <template #icon>
          <ArrowRightOnRectangleIcon />
        </template>
        Sign Out
      </DropdownItem>
    </template>
  </Dropdown>
</template>
