<script setup>
import { computed, inject, onMounted, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import NProgress from 'nprogress'
import find from 'lodash/find'
import useNotifications from '@/Composables/useNotifications'
import SidebarContent from '@/Layouts/Child/SidebarContent.vue'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import NoAccountsConnected from '@/Components/Account/NoAccountsConnected.vue'
import DropdownSelect from '@/Components/Dropdown/DropdownSelect.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import CalendarDateRange from '@/Icons/CalendarDateRange.vue'
import TwitterReports from '@/Components/Report/TwitterReports.vue'
import FacebookPageReports from '@/Components/Report/FacebookPageReports.vue'
import FacebookGroupReports from '@/Components/Report/FacebookGroupReports.vue'
import MastodonReports from '@/Components/Report/MastodonReports.vue'
import PixelfedReports from '@/Components/Report/PixelfedReports.vue'
import BlueskyReports from '@/Components/Report/BlueskyReports.vue'

const props = defineProps({
  accounts: {
    required: true,
    type: Array
  }
})

const { notify } = useNotifications()
const appContext = inject('appContext')

const isLoading = ref(false)
const data = ref({
  metrics: {},
  audience: {}
})

const periods = {
  '7_days': 'Last 7 days',
  '30_days': 'Last 30 days',
  '90_days': 'Last 90 days'
}

const account = computed(() => find(props.accounts, { id: appContext.dashboard_filter.account_id }))

const selectAccount = selected => {
  appContext.dashboard_filter.account_id = selected.id
}

const selectPeriod = value => {
  appContext.dashboard_filter.period = value
}

const fetch = () => {
  isLoading.value = true
  NProgress.start()

  axios
    .get(route('mixpost.reports'), {
      params: appContext.dashboard_filter
    })
    .then(function (response) {
      data.value = response.data
    })
    .catch(() => {
      notify('error', 'Error retrieving analytics. Try again!')
    })
    .finally(() => {
      isLoading.value = false
      NProgress.done()
    })
}

const providers = {
  twitter: TwitterReports,
  facebook_page: FacebookPageReports,
  facebook_group: FacebookGroupReports,
  mastodon: MastodonReports,
  pixelfed: PixelfedReports,
  bluesky: BlueskyReports
}

const component = computed(() => {
  if (account.value === undefined) {
    return
  }

  return providers[account.value.provider]
})

onMounted(() => {
  if (!props.accounts.length) {
    return null
  }

  if (!account.value) {
    selectAccount(props.accounts[0])
    return null
  }

  fetch()
})

watch(appContext.dashboard_filter, () => {
  fetch()
})
</script>
<template>
  <Head title="Analytics" />

  <SidebarContent v-if="accounts.length" :sidebar-label="account?.name || ''">
    <template #sidebarHeader>
      <MenuGroupHeader>Accounts</MenuGroupHeader>
    </template>

    <template #sidebar>
      <MenuGroupBody class="gap-xs">
        <MenuItem
          v-for="item in accounts"
          :key="item.id"
          :active="account?.id === item.id"
          @click="selectAccount(item)"
        >
          <AccountLabel :account="item" />
        </MenuItem>
      </MenuGroupBody>
    </template>

    <PageHeader title="Analytics" />

    <div
      class="sticky top-0 z-10 -mx-base -mt-base px-base h-nav flex items-center justify-between gap-s bg-container-neutral-solid border-b border-border inset-shadow-highlight"
    >
      <span class="min-w-0 truncate font-medium text-base leading-tight">{{ account?.name }}</span>

      <DropdownSelect
        size="sm"
        placement="bottom-end"
        :label="periods[appContext.dashboard_filter.period]"
        class="shrink-0"
      >
        <template #icon>
          <CalendarDateRange />
        </template>

        <template #content>
          <div class="py-xs">
            <DropdownItem
              v-for="(label, key) in periods"
              :key="key"
              as="button"
              :is-active="appContext.dashboard_filter.period === key"
              @click="selectPeriod(key)"
            >
              {{ label }}
            </DropdownItem>
          </div>
        </template>
      </DropdownSelect>
    </div>

    <component :is="component" :data="data" :is-loading="isLoading" />
  </SidebarContent>

  <div v-else class="w-full mx-auto">
    <PageHeader title="Analytics" />

    <div class="row-px row-py">
      <NoAccountsConnected @connect="$inertia.visit(route('mixpost.accounts.index'))" />
    </div>
  </div>
</template>
