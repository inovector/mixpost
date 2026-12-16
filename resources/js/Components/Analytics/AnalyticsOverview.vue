<script setup>
import { Link } from '@inertiajs/vue3'
import { formatNumber } from '@/helpers'
import Panel from '@/Components/Surface/Panel.vue'
import ChartTrend from '@/Components/Chart/ChartTrend.vue'
import AnalyticsMetric from '@/Components/Analytics/AnalyticsMetric.vue'
import AnalyticsEmptyState from '@/Components/Analytics/AnalyticsEmptyState.vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import ChevronRightIcon from '@/Icons/ChevronRightMini.vue'

defineProps({
  overview: {
    type: Object,
    required: true
  },
  period: {
    type: String,
    required: true
  }
})

const signed = value => {
  if (value === null || value === undefined) return '–'

  return value > 0 ? `+${formatNumber(value)}` : formatNumber(value)
}

const growthClass = value => {
  if (!value) return 'text-fg-neutral-secondary'

  return value > 0 ? 'text-fg-success' : 'text-fg-error'
}
</script>
<template>
  <div class="mt-base">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-s">
      <AnalyticsMetric
        label="Followers"
        tooltip="The followers of all your accounts together"
        :value="overview.total_followers"
        size="primary"
      />
      <AnalyticsMetric
        label="Follower growth"
        tooltip="How many followers your accounts gained or lost during the selected period"
        :value="signed(overview.follower_growth)"
        size="primary"
        formatted
      />
      <AnalyticsMetric
        label="Posts published"
        tooltip="The posts published on your accounts during the selected period, with or without Mixpost"
        :value="overview.posts"
        size="primary"
      />
    </div>

    <Panel class="mt-s">
      <template #title>Audience</template>
      <template #description>The followers of all your accounts together, per day</template>
      <ChartTrend
        v-if="overview.audience.values.some(value => value !== null)"
        label="Followers"
        :labels="overview.audience.labels"
        :aggregates="overview.audience.values"
      />
      <AnalyticsEmptyState v-else message="No data available" />
    </Panel>

    <Panel class="mt-s" :with-padding="false">
      <template #title>Accounts</template>
      <template #description>Open an account to see its own analytics</template>

      <div
        class="hidden sm:grid grid-cols-[minmax(0,1fr)_6rem_6rem_6rem_1rem] gap-s px-base pb-xs text-xs font-medium text-fg-neutral-secondary"
      >
        <span>Account</span>
        <span class="text-right">Followers</span>
        <span class="text-right">Growth</span>
        <span class="text-right">Posts</span>
        <span />
      </div>

      <ul class="border-t border-border-light-neutral divide-y divide-border-light-neutral">
        <li v-for="row in overview.accounts" :key="row.account.id">
          <Link
            :href="route('mixpost.analytics', { account: row.account.uuid, period })"
            class="group grid grid-cols-[minmax(0,1fr)_auto] sm:grid-cols-[minmax(0,1fr)_6rem_6rem_6rem_1rem] items-center gap-x-s gap-y-xxs px-base py-s text-sm text-fg-neutral-primary transition-colors ease-in-out duration-200 hover:bg-container-neutral last:rounded-b-default"
          >
            <AccountLabel :account="row.account" />

            <span class="sm:hidden text-right text-fg-neutral-secondary tabular-nums">
              {{ row.followers === null ? '–' : formatNumber(row.followers) }} followers
            </span>

            <span class="hidden sm:block text-right font-medium tabular-nums">{{
              row.followers === null ? '–' : formatNumber(row.followers)
            }}</span>
            <span
              class="hidden sm:block text-right tabular-nums"
              :class="growthClass(row.follower_growth)"
              >{{ signed(row.follower_growth) }}</span
            >
            <span class="hidden sm:block text-right tabular-nums">{{ formatNumber(row.posts) }}</span>
            <ChevronRightIcon
              class="hidden sm:block size-4! text-fg-neutral-tertiary opacity-0 group-hover:opacity-100 transition-opacity"
            />
          </Link>
        </li>
      </ul>
    </Panel>
  </div>
</template>
