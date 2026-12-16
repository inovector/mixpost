<script setup>
import ProFeaturesPanel from '../Pro/ProFeaturesPanel.vue'
import PureButton from '../Button/PureButton.vue'
import useHiddenForDays from '@/Composables/useHiddenForDays'
import { PRO_NETWORKS } from '@/Constants/ProNetworks'
import TopPostsIcon from '../../Icons/StarMini.vue'
import ClockIcon from '../../Icons/ClockMini.vue'
import HashtagIcon from '../../Icons/HashtagMini.vue'
import CalendarIcon from '../../Icons/CalendarMini.vue'

const { isHidden, hide } = useHiddenForDays('mixpost-analytics-pro-hidden-until', 30)

const groups = [
  {
    title: 'Learn what works',
    items: [
      {
        placement: 'analytics_top_posts',
        icon: TopPostsIcon,
        label: 'Top posts',
        desc: 'Rank your posts by engagement and open any of them.'
      },
      {
        placement: 'analytics_best_time',
        icon: ClockIcon,
        label: 'Best time to post',
        desc: 'The day and hour your audience responds most.'
      },
      {
        placement: 'analytics_hashtags',
        icon: HashtagIcon,
        label: 'Hashtags',
        desc: 'The hashtags on the posts that get the most engagement.'
      },
      {
        placement: 'analytics_compare',
        icon: CalendarIcon,
        label: 'Comparisons and custom ranges',
        desc: 'How each number changed since the period before.'
      }
    ]
  },
  { title: 'Analytics for more networks', placement: 'analytics_networks', networks: PRO_NETWORKS }
]
</script>
<template>
  <div v-if="!isHidden" class="mt-s rounded-default surface-navigation shadow-pro-soft p-base">
    <ProFeaturesPanel :groups="groups" placement="analytics_panel" wide>
      <template #action>
        <PureButton size="xs" @click="hide">Hide for 30 days</PureButton>
      </template>
    </ProFeaturesPanel>
  </div>
</template>
