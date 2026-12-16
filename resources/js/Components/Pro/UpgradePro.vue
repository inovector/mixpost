<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Modal from '../Modal/Modal.vue'
import PureButton from '../Button/PureButton.vue'
import TertiaryButton from '../Button/TertiaryButton.vue'
import SecondaryButton from '../Button/SecondaryButton.vue'
import Badge from '../DataDisplay/Badge.vue'
import ProLabel from './ProLabel.vue'
import UnlockButton from './UnlockButton.vue'
import ProStar from '../../Icons/ProStar.vue'
import InstagramIcon from '../../Icons/Instagram.vue'
import LinkedinIcon from '../../Icons/Linkedin.vue'
import TikTokIcon from '../../Icons/TikTok.vue'
import YoutubeIcon from '../../Icons/Youtube.vue'
import CheckIcon from '../../Icons/CheckMini.vue'
import XMarkMini from '../../Icons/XMarkMini.vue'
import ArrowTopRightIcon from '../../Icons/ArrowTopRightOnSquareMini.vue'
import germanFlag from '@img/flags/de.svg'
import frenchFlag from '@img/flags/fr.svg'
import spanishFlag from '@img/flags/es.svg'
import italianFlag from '@img/flags/it.svg'
import { UPSELL_CAMPAIGN, UPSELL_PRICES, UPSELL_SURFACE, upsellUrl } from '@/Constants/Upsell'

const props = defineProps({
  // Where in Lite the modal was opened, carried into the links so the site can tell which feature drew the click.
  placement: {
    type: String,
    default: 'unknown'
  },
  // Off where a control that can't hold the modal opens it, such as an item of a dropdown that closes on click.
  withTrigger: {
    type: Boolean,
    default: true
  }
})

const cloudUrl = computed(() =>
  upsellUrl(UPSELL_CAMPAIGN.TRY_CLOUD, props.placement, UPSELL_SURFACE.MODAL)
)

const show = ref(false)

const open = () => {
  show.value = true
}

const close = () => {
  show.value = false
}

defineExpose({ open })

// A click on a locked feature is the strongest signal of intent there is, so that feature becomes the
// headline: the modal answers the question the user had before it lists anything else.
const SPOTLIGHTS = {
  editor_ai: {
    headline: 'Write better posts in seconds with the AI Assistant',
    desc: 'Draft a post from an idea or polish the one you wrote, right inside the editor.'
  },
  editor_hashtags: {
    headline: 'Add the right hashtags in one click',
    desc: 'Save the hashtags you use for each topic as a group and add the whole group to any post.'
  },
  editor_variables: {
    headline: 'Write it once, reuse it in every post',
    desc: 'Turn a signature, a link or an offer into a variable. Change it in one place and every post that uses it follows.'
  },
  editor_templates: {
    headline: 'Never start a recurring post from a blank page',
    desc: 'Save announcements, weekly tips and promotions as templates and reuse them in a click.'
  },
  editor_first_comment: {
    headline: 'Publish the first comment with your post',
    desc: 'Keep links and hashtags out of the caption, or split a long text into a thread.'
  },
  editor_reels_stories: {
    headline: 'Publish Facebook Reels and Stories',
    desc: 'Choose whether a video goes out as a feed post, a Reel or a Story, with the checks each one needs.'
  },
  editor_comments: {
    headline: 'Talk about a post with your team, right next to it',
    desc: 'Leave comments, mention teammates and see who changed what and when.'
  },
  composer_queue: {
    headline: 'Fill your schedule without picking a time for every post',
    desc: 'Set your posting times once. Each post you add to the queue takes the next free slot.'
  },
  media_upload_folder: {
    headline: 'Upload a whole folder at once',
    desc: 'Bring in every image and video from a shoot in one go and keep them organized.'
  },
  media_upload_ai: {
    headline: 'Create an image for your post with AI',
    desc: 'Describe the image you need and add it to your post without leaving Mixpost.'
  },
  media_upload_url: {
    headline: 'Add media straight from a link',
    desc: 'Paste the URL of an image or video and Mixpost adds it to your media library.'
  },
  media_favorites: {
    headline: 'Keep the media you reuse one click away',
    desc: 'Star logos, product photos and other images you use often, and find them in one place.'
  },
  media_recents: {
    headline: 'Get back to the media you just used',
    desc: 'See what you used last without searching the whole library.'
  },
  media_new_folder: {
    headline: 'Organize your media into folders',
    desc: 'Sort images and videos by campaign, client or topic.'
  },
  analytics_top_posts: {
    headline: 'See which of your posts work best',
    desc: 'Rank your posts by engagement and open any of them to see how it performed.'
  },
  analytics_best_time: {
    headline: 'Post on the day and at the hour your audience responds',
    desc: 'Mixpost reads the engagement of your own posts and tells you when to publish the next one.'
  },
  analytics_hashtags: {
    headline: 'Find the hashtags that bring engagement',
    desc: 'See which hashtags appear on the posts your audience engages with most.'
  },
  analytics_compare: {
    headline: 'See how every number changed',
    desc: 'Compare each metric with the period before, and look at any date range you choose.'
  },
  // `languages` sit between `desc` and `descAfter`, each with its flag.
  profile_language: {
    headline: 'Use Mixpost in your own language',
    desc: 'Switch the interface to',
    languages: [
      { name: 'German', flag: germanFlag },
      { name: 'French', flag: frenchFlag },
      { name: 'Spanish', flag: spanishFlag },
      { name: 'Italian', flag: italianFlag }
    ],
    descAfter: 'and more, for you and for each person on your team.'
  }
}

// The hint under a Facebook video asks the same question as the Reels & Stories row, from its own place.
SPOTLIGHTS.editor_facebook_reel = SPOTLIGHTS.editor_reels_stories

// The period picker asks for the same thing as the comparison row in the analytics panel.
SPOTLIGHTS.analytics_period = SPOTLIGHTS.analytics_compare

const spotlight = computed(() => SPOTLIGHTS[props.placement] ?? null)

// The networks Lite lacks and workspaces connect most, in their brand colours. TikTok draws its mark
// in black with a cyan and a red copy offset behind it, so the name gets the same three colours: the
// text colour (black on a light theme, still readable on a dark one) with the two offsets as shadows.
const headlineNetworks = [
  { name: 'Instagram', icon: InstagramIcon, colorClass: 'text-instagram' },
  { name: 'LinkedIn', icon: LinkedinIcon, colorClass: 'text-linkedin' },
  {
    name: 'TikTok',
    icon: TikTokIcon,
    colorClass:
      'text-fg-neutral-primary [text-shadow:-1px_-1px_0_var(--color-tiktok-splash),1px_1px_0_var(--color-tiktok-accent)]',
    iconClass: '[filter:drop-shadow(-1px_-1px_0_var(--color-tiktok-splash))_drop-shadow(1px_1px_0_var(--color-tiktok-accent))]'
  },
  { name: 'YouTube', icon: YoutubeIcon, colorClass: 'text-youtube' }
]

// Written as what the user gains, each line still naming the feature behind it so the promise stays
// concrete. Ordered by the reasons people upgrade most: reach first, then time, then control.
const groups = computed(() => [
  {
    title: 'Reach more people',
    items: [
      // The general headline already names the four biggest networks, so the list carries on from it.
      spotlight.value
        ? 'Be on Instagram, LinkedIn, TikTok, YouTube and 3 more networks'
        : 'Also Google Business Profile, Pinterest and Threads',
      'Post when your audience is most active',
      'Start conversations with a first comment or a thread'
    ]
  },
  {
    title: 'Save time on every post',
    items: [
      'Get a first draft in seconds with the AI Assistant',
      'Reuse what works with templates, hashtag groups and variables',
      'Schedule posts straight from Claude or ChatGPT'
    ]
  },
  {
    title: 'Grow with confidence',
    items: [
      'See which posts work with advanced analytics',
      'Keep each brand or client in its own workspace',
      'Approve every post before it goes live'
    ]
  }
])

const proPoints = [
  'Every social platform Mixpost supports',
  'Unlimited users and social accounts',
  'Runs on your server, your data stays with you'
]

const cloudPoints = [
  'Ready in minutes, nothing to install',
  'No server, updates or backups to manage',
  'AI Assistant, advanced analytics and best times to post included'
]
</script>
<template>
  <template v-if="withTrigger">
    <div v-if="!$slots.trigger" role="button" class="relative" @click="open">
      <ProLabel />
    </div>

    <div v-else role="button" class="relative" @click="open">
      <slot name="trigger" />
    </div>
  </template>

  <Modal :show="show" max-width="5xl" :closeable="true" dialog-class="overflow-clip" @close="close">
    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby="upgrade-pro-title"
      class="relative bg-surface"
    >
      <!-- The Pro light along the edges, laid over the sections: an inset shadow on the dialog itself
           would sit under their backgrounds. -->
      <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-10 shadow-pro" />

      <div class="relative overflow-hidden surface-navigation px-base pt-base pb-m sm:px-l sm:pt-l">
        <div class="relative flex items-start justify-between gap-base">
          <span
            class="inline-flex items-center gap-xxs rounded-full bg-surface px-s py-xxs text-xs font-semibold text-primary-500 shadow-pro"
          >
            <ProStar class="size-4!" />
            Upgrade to Mixpost Pro
          </span>

          <PureButton aria-label="Close" class="-mt-xxs -mr-xxs" @click="close">
            <XMarkMini />
          </PureButton>
        </div>

        <h2
          id="upgrade-pro-title"
          class="relative mt-m max-w-2xl text-xl font-semibold text-fg-neutral-primary sm:text-2xl text-balance"
        >
          <template v-if="spotlight">{{ spotlight.headline }}</template>
          <template v-else>
            Take your posts to
            <!-- Logo, name and the comma after it stay on one line, so a wrap never strands the comma. -->
            <template v-for="(network, index) in headlineNetworks" :key="network.name">
              <span class="whitespace-nowrap"
                ><span :class="network.colorClass"
                  ><component
                    :is="network.icon"
                    class="mr-[0.2em] inline-block size-[0.85em]! align-[-0.1em]"
                    :class="network.iconClass"
                    aria-hidden="true"
                  />{{ network.name }}</span
                >{{ index < headlineNetworks.length - 2 ? ',' : '' }}</span
              >{{ index === headlineNetworks.length - 2 ? ' and ' : ' ' }}
            </template>
          </template>
        </h2>
        <p
          v-if="spotlight"
          class="relative mt-xs max-w-2xl text-base text-fg-neutral-primary text-pretty"
        >
          {{ spotlight.desc }}
          <template v-for="language in spotlight.languages" :key="language.name">
            <span class="whitespace-nowrap font-medium">
              <img :src="language.flag" alt="" class="mx-[0.15em] inline-block h-[0.85em] w-auto rounded-[2px] align-[-0.05em]" />{{ language.name }},
            </span>
          </template>
          {{ spotlight.descAfter }}
        </p>
      </div>

      <div class="surface-navigation">
        <p
          v-if="spotlight"
          class="px-base pb-s text-xs font-medium uppercase tracking-wide text-fg-neutral-secondary sm:px-l"
        >
          Also in Pro
        </p>

        <!-- Edge to edge, with shared lines between the cells as on mixpost.app: the grid belongs to
             the modal, not to the padded column inside it. -->
        <div class="grid grid-cols-1 border-y border-border md:grid-cols-3">
          <div
            v-for="group in groups"
            :key="group.title"
            class="border-b border-border p-base last:border-b-0 md:border-r md:border-b-0 md:last:border-r-0"
          >
            <p class="text-base font-semibold text-fg-neutral-primary">{{ group.title }}</p>
            <ul class="mt-s flex flex-col gap-s">
              <!-- The warm brown of mixpost.app's text, on the light theme only: on a dark one it would
                   not read, so the app's own text colour takes over there. -->
              <li
                v-for="item in group.items"
                :key="item"
                class="flex items-start gap-xs font-sans text-sm font-medium text-[#66441e] [:root[data-appearance='dark']_&]:text-fg-neutral-primary"
              >
                <CheckIcon class="mt-px size-5! shrink-0" />
                {{ item }}
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Two ways to get there, laid out like the pricing table on mixpost.app: plans as columns of one
           grid with shared lines, the recommended one marked by a badge and the filled button. Pro
           leads: whoever installed Lite chose to self-host, and a one-time price is what sets it apart.
           Cloud is the way out for whoever is tired of running servers. -->
      <p class="px-base pt-m text-base font-semibold text-fg-neutral-primary sm:px-l">
        Choose how you run it
      </p>

      <div class="mt-s grid grid-cols-1 border-y border-border md:grid-cols-2">
        <div
          class="flex flex-col gap-base border-b border-border p-base sm:px-l md:border-r md:border-b-0"
        >
          <div>
            <div class="flex flex-wrap items-center gap-xs">
              <h3 class="text-xl font-semibold text-fg-neutral-primary">Mixpost Pro</h3>
              <Badge variant="success" size="sm">Self-hosted</Badge>
            </div>
            <p class="mt-xxs text-sm text-fg-neutral-primary">On your own server, with your data.</p>
          </div>

          <p class="flex items-baseline gap-xxs">
            <span class="text-3xl font-medium text-fg-neutral-primary">{{ UPSELL_PRICES.PRO }}</span>
            <span class="text-fg-neutral-secondary">one-time</span>
          </p>

          <UnlockButton :placement="placement" class="mt-0!" />

          <Link
            :href="route('mixpost.upgrade')"
            class="-mt-xs self-center text-sm font-medium link-primary"
            @click="close"
          >
            Already have a license? Upgrade this install
          </Link>

          <div>
            <p class="text-xs font-medium text-fg-neutral-primary">What's included:</p>
            <ul class="mt-s flex flex-col gap-xs">
              <li v-for="point in proPoints" :key="point" class="flex items-start gap-xs text-sm text-fg-neutral-primary">
                <CheckIcon class="mt-px size-5! shrink-0 text-fg-neutral-primary" />
                {{ point }}
              </li>
            </ul>
          </div>
        </div>

        <div class="flex flex-col gap-base p-base sm:px-l">
          <div>
            <div class="flex flex-wrap items-center gap-xs">
              <h3 class="text-xl font-semibold text-fg-neutral-primary">Mixpost Cloud</h3>
              <Badge variant="info" size="sm">Managed cloud</Badge>
            </div>
            <p class="mt-xxs text-sm text-fg-neutral-primary">The full Mixpost, without a server to run.</p>
          </div>

          <p class="flex items-baseline gap-xxs">
            <span class="text-fg-neutral-secondary">From</span>
            <span class="text-3xl font-medium text-fg-neutral-primary">{{ UPSELL_PRICES.CLOUD_FROM }}</span>
            <span class="text-fg-neutral-secondary">/ month</span>
          </p>

          <SecondaryButton :href="cloudUrl" native target="_blank" rel="noopener" class="w-full justify-center">
            Start {{ UPSELL_PRICES.CLOUD_TRIAL_DAYS }}-day free trial
            <ArrowTopRightIcon class="ml-xxs size-4!" />
          </SecondaryButton>

          <div>
            <p class="text-xs font-medium text-fg-neutral-primary">What's included:</p>
            <ul class="mt-s flex flex-col gap-xs">
              <li v-for="point in cloudPoints" :key="point" class="flex items-start gap-xs text-sm text-fg-neutral-primary">
                <CheckIcon class="mt-px size-5! shrink-0 text-fg-neutral-primary" />
                {{ point }}
              </li>
            </ul>
          </div>
        </div>
      </div>

      <div
        class="flex flex-col-reverse items-center gap-xs px-base py-s sm:flex-row sm:justify-between sm:px-l"
      >
        <p class="text-xs text-fg-neutral-secondary">Prices exclude VAT.</p>
        <TertiaryButton @click="close">Not now, keep using Lite</TertiaryButton>
      </div>
    </div>
  </Modal>
</template>
