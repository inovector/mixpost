<script setup>
import AdminLayout from '@/Layouts/Admin.vue'
import { ref, markRaw, defineAsyncComponent } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import SidebarContent from '@/Layouts/Child/SidebarContent.vue'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import FacebookIcon from '@/Icons/Facebook.vue'
import TwitterIcon from '@/Icons/Twitter.vue'
import UnsplashIcon from '@/Icons/Unsplash.vue'
import GiphyIcon from '@/Icons/Giphy.vue'
import BlueskyIcon from '@/Icons/Bluesky.vue'
import MastodonIcon from '@/Icons/Mastodon.vue'
import PixelfedIcon from '@/Icons/Pixelfed.vue'

defineOptions({ layout: AdminLayout })

const TwitterServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/TwitterServiceForm.vue')
)
const FacebookServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/FacebookServiceForm.vue')
)
const BlueskyServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/BlueskyServiceForm.vue')
)
const ServerAppsManager = defineAsyncComponent(
  () => import('@/Components/ServiceForm/ServerAppsManager.vue')
)
const UnsplashServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/UnsplashServiceForm.vue')
)
const GiphyServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/GiphyServiceForm.vue')
)

const pageTitle = 'Third Party Services'

const props = defineProps(['services', 'mastodonServers', 'pixelfedServers'])

const form = useForm(props.services)

const tab = ref('facebook')

const tabGroups = [
  {
    label: 'Social platforms',
    items: [
      {
        key: 'facebook',
        label: 'Facebook',
        icon: markRaw(FacebookIcon),
        iconClass: 'text-facebook'
      },
      {
        key: 'twitter',
        label: 'X',
        icon: markRaw(TwitterIcon),
        iconClass: 'text-fg-neutral-primary'
      },
      {
        key: 'bluesky',
        label: 'Bluesky',
        icon: markRaw(BlueskyIcon),
        iconClass: 'text-bluesky'
      },
      {
        key: 'mastodon',
        label: 'Mastodon',
        icon: markRaw(MastodonIcon),
        iconClass: 'text-mastodon'
      },
      {
        key: 'pixelfed',
        label: 'Pixelfed',
        icon: markRaw(PixelfedIcon),
        iconClass: 'text-pixelfed'
      }
    ]
  },
  {
    label: 'Media',
    items: [
      {
        key: 'unsplash',
        label: 'Unsplash',
        icon: markRaw(UnsplashIcon),
        iconClass: 'text-fg-neutral-primary'
      },
      { key: 'giphy', label: 'Giphy', icon: markRaw(GiphyIcon), iconClass: '' }
    ]
  }
]
</script>
<template>
  <Head :title="pageTitle" />

  <SidebarContent>
    <template #sidebar>
      <div v-for="group in tabGroups" :key="group.label">
        <MenuGroupHeader class="mb-s">{{ group.label }}</MenuGroupHeader>

        <MenuGroupBody>
          <MenuItem
            v-for="item in group.items"
            :key="item.key"
            :active="tab === item.key"
            role="tab"
            :aria-selected="tab === item.key ? 'true' : 'false'"
            @click="tab = item.key"
          >
            <template #icon>
              <component :is="item.icon" :class="item.iconClass" />
            </template>
            {{ item.label }}
          </MenuItem>
        </MenuGroupBody>
      </div>
    </template>

    <PageHeader
      :title="pageTitle"
      description="This page is for storing the credentials for third party services."
    />

    <template v-if="tab === 'facebook'">
      <FacebookServiceForm :form="form.facebook" />
    </template>

    <template v-if="tab === 'twitter'">
      <TwitterServiceForm :form="form.twitter" />
    </template>

    <template v-if="tab === 'bluesky'">
      <BlueskyServiceForm :form="form.bluesky" />
    </template>

    <template v-if="tab === 'mastodon'">
      <ServerAppsManager
        provider="mastodon"
        name="Mastodon"
        :servers="mastodonServers"
        delete-route="mixpost.services.deleteMastodonService"
        recreate-route="mixpost.services.recreateMastodonService"
      />
    </template>

    <template v-if="tab === 'pixelfed'">
      <ServerAppsManager
        provider="pixelfed"
        name="Pixelfed"
        :servers="pixelfedServers"
        delete-route="mixpost.services.deletePixelfedService"
        recreate-route="mixpost.services.recreatePixelfedService"
      />
    </template>

    <template v-if="tab === 'unsplash'">
      <UnsplashServiceForm :form="form.unsplash" />
    </template>

    <template v-if="tab === 'giphy'">
      <GiphyServiceForm :form="form.giphy" />
    </template>
  </SidebarContent>
</template>
