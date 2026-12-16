<script setup>
import { computed, ref } from 'vue'
import Panel from '@/Components/Surface/Panel.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'
import ProStar from '@/Icons/ProStar.vue'
import CheckIcon from '@/Icons/Check.vue'
import ArrowTopRightIcon from '@/Icons/ArrowTopRightOnSquareMini.vue'
import { UPSELL_CAMPAIGN, upsellUrl } from '@/Constants/Upsell'
import BestTime from './ProPreview/BestTime.vue'
import WeeklyRecap from './ProPreview/WeeklyRecap.vue'
import ReusePost from './ProPreview/ReusePost.vue'

const props = defineProps({
  // Posts published over the last year, so the pitch can start from the user's own work.
  publishedCount: {
    type: Number,
    default: null
  }
})

// Hidden per browser for a month: an offer the user can put away is one they do not learn to resent.
const STORAGE_KEY = 'mixpost-home-pro-hidden-until'
const HIDE_DAYS = 30

const readHidden = () => {
  try {
    return Number(window.localStorage.getItem(STORAGE_KEY)) > Date.now()
  } catch {
    return false
  }
}

const isHidden = ref(readHidden())

const hide = () => {
  try {
    window.localStorage.setItem(STORAGE_KEY, String(Date.now() + HIDE_DAYS * 24 * 60 * 60 * 1000))
  } catch {
    // Without storage the card simply comes back on the next visit.
  }

  isHidden.value = true
}

const pitch = computed(() => {
  const count = props.publishedCount

  if (count) {
    const posts = count === 1 ? '1 post' : `${count} posts`

    return `You published ${posts} this year. Pro shows which ones worked best and when to post the next.`
  }

  return 'Pro shows which posts work best and when your audience is listening.'
})

const previews = [
  { title: 'Best time to post', component: BestTime },
  { title: 'Weekly recap', component: WeeklyRecap },
  { title: 'Reuse a winner', component: ReusePost }
]

const PLACEMENT = 'home_card'

const cloudUrl = upsellUrl(UPSELL_CAMPAIGN.TRY_CLOUD, PLACEMENT)

const benefits = [
  'Publish to Instagram, LinkedIn, TikTok and YouTube',
  'AI Assistant to write and polish your posts',
  'Connect Claude or ChatGPT and schedule posts straight from chat'
]
</script>
<template>
  <Panel v-if="!isHidden">
    <template #title>
      <span class="inline-flex items-center gap-xs">
        Do more with Mixpost Pro
        <ProLabel />
      </span>
    </template>
    <template #description>{{ pitch }}</template>

    <template #action>
      <PureButton size="xs" @click="hide">Hide for 30 days</PureButton>
    </template>

    <!-- Sample data, labelled and faded so it never reads as the user's own numbers. -->
    <div aria-hidden="true" inert class="grid grid-cols-1 gap-s md:grid-cols-3 select-none">
      <div
        v-for="preview in previews"
        :key="preview.title"
        class="rounded-default border border-border p-s"
      >
        <div class="flex items-center justify-between gap-xs">
          <span class="text-sm font-medium">{{ preview.title }}</span>
          <span
            class="rounded-square bg-container-neutral-strong px-xxs text-[11px] font-medium text-fg-neutral-secondary"
          >
            Example
          </span>
        </div>

        <div class="mt-xs opacity-70">
          <component :is="preview.component" />
        </div>
      </div>
    </div>

    <div class="mt-base flex flex-col gap-base md:flex-row md:items-end md:justify-between">
      <ul class="flex flex-col gap-xxs text-sm">
        <li v-for="benefit in benefits" :key="benefit" class="flex items-start gap-xs">
          <CheckIcon class="mt-0.5 size-4! shrink-0 text-fg-success" />
          {{ benefit }}
        </li>
      </ul>

      <UpgradePro :placement="PLACEMENT">
        <template #trigger>
          <button
            type="button"
            class="inline-flex shrink-0 items-center gap-xxs rounded-full bg-surface px-base py-xs text-sm font-semibold text-primary-500 shadow-pro-button transition-shadow ease-in-out duration-200 hover:shadow-pro-button-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500"
          >
            <ProStar class="size-4!" />
            Upgrade to Pro
          </button>
        </template>
      </UpgradePro>
    </div>

    <!-- The other way up: for someone who installed Lite, keeping the server, the queue worker and
         the scheduler running is often the real cost, and Cloud takes that away. -->
    <div
      class="mt-base pt-base border-t border-border flex flex-col gap-xs sm:flex-row sm:items-center sm:justify-between"
    >
      <p class="text-sm text-fg-neutral-secondary">
        <span class="font-medium text-fg-neutral-primary">Rather not run a server?</span>
        Start in minutes with Mixpost Cloud, nothing to install or maintain. AI Assistant and advanced analytics included.
      </p>

      <a
        :href="cloudUrl"
        target="_blank"
        rel="noopener"
        class="inline-flex shrink-0 items-center gap-xxs text-sm font-medium link-primary"
      >
        Try Mixpost Cloud
        <ArrowTopRightIcon class="size-4!" />
      </a>
    </div>
  </Panel>
</template>
