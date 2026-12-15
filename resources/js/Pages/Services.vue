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
import TenorIcon from '@/Icons/Tenor.vue'

defineOptions({ layout: AdminLayout })

const TwitterServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/TwitterServiceForm.vue')
)
const FacebookServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/FacebookServiceForm.vue')
)
const UnsplashServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/UnsplashServiceForm.vue')
)
const TenorServiceForm = defineAsyncComponent(
  () => import('@/Components/ServiceForm/TenorServiceForm.vue')
)

const pageTitle = 'Third Party Services'

const props = defineProps(['services'])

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
      { key: 'tenor', label: 'Tenor', icon: markRaw(TenorIcon), iconClass: '' }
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

    <template v-if="tab === 'unsplash'">
      <UnsplashServiceForm :form="form.unsplash" />
    </template>

    <template v-if="tab === 'tenor'">
      <TenorServiceForm :form="form.tenor" />
    </template>
  </SidebarContent>
</template>
