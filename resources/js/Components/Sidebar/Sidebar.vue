<script setup>
import { Link } from '@inertiajs/vue3'
import Logo from '@/Components/DataDisplay/Logo.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'
import PlusIcon from '@/Icons/PlusMini.vue'
import HomeIcon from '@/Icons/Home.vue'
import ChartBarIcon from '@/Icons/ChartBar.vue'
import DocumentTextIcon from '@/Icons/DocumentText.vue'
import CalendarIcon from '@/Icons/Calendar.vue'
import PhotoIcon from '@/Icons/Photo.vue'
import ShareIcon from '@/Icons/Share.vue'
</script>
<template>
  <div class="w-full h-full flex gap-xs flex-col border-r border-border">
    <div class="w-full h-nav shrink-0 flex items-center px-base border-b border-border">
      <Link :href="route('mixpost.dashboard')" class="shrink-0 flex items-center">
        <Logo classes="h-8" />
      </Link>
    </div>

    <div class="flex px-m py-xs">
      <PrimaryButton :href="route('mixpost.posts.create')" class="w-full justify-center">
        <template #icon>
          <PlusIcon />
        </template>

        New post
      </PrimaryButton>
    </div>

    <div class="flex-1 min-h-0 flex flex-col overflow-y-auto px-base">
      <MenuGroupBody>
        <MenuItem :url="route('mixpost.dashboard')" :active="$page.component === 'Home'">
          <template #icon>
            <HomeIcon />
          </template>
          Home
        </MenuItem>
        <MenuItem :url="route('mixpost.analytics')" :active="$page.component === 'Analytics'">
          <template #icon>
            <ChartBarIcon />
          </template>
          Analytics
        </MenuItem>
      </MenuGroupBody>

      <MenuGroupHeader class="mt-base mb-s">Content</MenuGroupHeader>
      <MenuGroupBody>
        <MenuItem :url="route('mixpost.posts.index')" :active="$page.component === 'Posts/Index'">
          <template #icon>
            <DocumentTextIcon />
          </template>
          Posts
        </MenuItem>
        <MenuItem :url="route('mixpost.calendar')" :active="$page.component === 'Calendar'">
          <template #icon>
            <CalendarIcon />
          </template>
          Calendar
        </MenuItem>
        <MenuItem :url="route('mixpost.media.index')" :active="$page.component === 'Media'">
          <template #icon>
            <PhotoIcon />
          </template>
          Media Library
        </MenuItem>
      </MenuGroupBody>

      <MenuGroupHeader class="mt-base mb-s">Configuration</MenuGroupHeader>
      <MenuGroupBody>
        <MenuItem
          :url="route('mixpost.accounts.index')"
          :active="$page.component === 'Accounts/Accounts'"
        >
          <template #icon>
            <ShareIcon />
          </template>
          Accounts
        </MenuItem>
      </MenuGroupBody>
    </div>

    <div class="shrink-0 flex items-center px-base py-s border-t border-border">
      <UpgradePro placement="sidebar">
        <template #trigger>
          <ProLabel
            name="Add Instagram &amp; more"
            padding-class="py-xxs px-xs"
            class="text-xs! whitespace-nowrap transition-shadow duration-200 ease-in-out hover:shadow-pro-button-hover"
          />
        </template>
      </UpgradePro>
    </div>
  </div>
</template>
