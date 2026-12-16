<script setup>
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SidebarContent from '@/Layouts/Child/SidebarContent.vue'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import NoAccountsConnected from '@/Components/Account/NoAccountsConnected.vue'
import DropdownSelect from '@/Components/Dropdown/DropdownSelect.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'
import AnalyticsOverview from '@/Components/Analytics/AnalyticsOverview.vue'
import AnalyticsProFeatures from '@/Components/Analytics/AnalyticsProFeatures.vue'
import CalendarDateRange from '@/Icons/CalendarDateRange.vue'
import ChartBar from '@/Icons/ChartBar.vue'
import ProStar from '@/Icons/ProStar.vue'
import TwitterReports from '@/Components/Report/TwitterReports.vue'
import FacebookPageReports from '@/Components/Report/FacebookPageReports.vue'
import FacebookGroupReports from '@/Components/Report/FacebookGroupReports.vue'
import MastodonReports from '@/Components/Report/MastodonReports.vue'
import PixelfedReports from '@/Components/Report/PixelfedReports.vue'
import BlueskyReports from '@/Components/Report/BlueskyReports.vue'

// Each account has its own address and the overview has the bare one, with the period in the query,
// so a view can be bookmarked, shared and reopened from the browser history.
const props = defineProps({
  accounts: {
    required: true,
    type: Array
  },
  account: {
    type: Object,
    default: null
  },
  period: {
    type: String,
    required: true
  },
  reports: {
    type: Object,
    default: null
  },
  overview: {
    type: Object,
    default: null
  }
})

const isLoading = ref(false)

// The dropdown unmounts its items when it closes, so the modal its Pro item opens lives outside it.
const periodUpgrade = ref(null)

const periods = {
  '7_days': 'Last 7 days',
  '30_days': 'Last 30 days',
  '90_days': 'Last 90 days'
}

const analyticsUrl = account =>
  route('mixpost.analytics', account ? { account: account.uuid, period: props.period } : { period: props.period })

const selectPeriod = value => {
  router.get(
    route('mixpost.analytics', props.account ? { account: props.account.uuid, period: value } : { period: value }),
    {},
    {
      preserveState: true,
      preserveScroll: true,
      only: ['period', 'reports', 'overview'],
      onStart: () => (isLoading.value = true),
      onFinish: () => (isLoading.value = false)
    }
  )
}

const providers = {
  twitter: TwitterReports,
  facebook_page: FacebookPageReports,
  facebook_group: FacebookGroupReports,
  mastodon: MastodonReports,
  pixelfed: PixelfedReports,
  bluesky: BlueskyReports
}

const component = computed(() => (props.account ? providers[props.account.provider] : null))

const reportData = computed(() => props.reports ?? { metrics: {}, audience: {} })

const title = computed(() => props.account?.name ?? 'Overview')
</script>
<template>
  <Head :title="account ? `${account.name} · Analytics` : 'Analytics'" />

  <SidebarContent v-if="accounts.length" :sidebar-label="title">
    <template #sidebar>
      <MenuGroupBody class="gap-xs">
        <MenuItem :url="analyticsUrl(null)" :active="!account">
          <template #icon>
            <ChartBar />
          </template>
          Overview
        </MenuItem>
      </MenuGroupBody>

      <MenuGroupHeader class="mt-base">Accounts</MenuGroupHeader>

      <MenuGroupBody class="gap-xs">
        <MenuItem
          v-for="item in accounts"
          :key="item.id"
          :url="analyticsUrl(item)"
          :active="account?.id === item.id"
        >
          <AccountLabel :account="item" />
        </MenuItem>
      </MenuGroupBody>
    </template>

    <PageHeader title="Analytics" />

    <div
      class="sticky top-0 z-10 -mx-base -mt-base px-base h-nav flex items-center justify-between gap-s bg-container-neutral-solid border-b border-border inset-shadow-highlight"
    >
      <span class="min-w-0 truncate font-medium text-base leading-tight">{{ title }}</span>

      <DropdownSelect
        size="sm"
        placement="bottom-end"
        :label="periods[period]"
        width-classes="w-64"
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
              :is-active="period === key"
              @click="selectPeriod(key)"
            >
              {{ label }}
            </DropdownItem>
          </div>

          <div class="py-xs border-t border-border">
            <DropdownItem as="button" @click="periodUpgrade.open()">
              <template #icon>
                <ProStar class="text-primary-500" />
              </template>
              Custom range and comparisons
            </DropdownItem>
          </div>
        </template>
      </DropdownSelect>

      <UpgradePro ref="periodUpgrade" placement="analytics_period" :with-trigger="false" />
    </div>

    <AnalyticsOverview v-if="!account && overview" :overview="overview" :period="period" />

    <component :is="component" v-else-if="component" :data="reportData" :is-loading="isLoading" />

    <AnalyticsProFeatures />
  </SidebarContent>

  <div v-else class="w-full mx-auto">
    <PageHeader title="Analytics" />

    <div class="row-px row-py">
      <NoAccountsConnected @connect="$inertia.visit(route('mixpost.accounts.index'))" />
    </div>
  </div>
</template>
