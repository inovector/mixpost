<script setup>
import Panel from '@/Components/Surface/Panel.vue'
import ChartTrend from '@/Components/Chart/ChartTrend.vue'
import AnalyticsMetric from '@/Components/Analytics/AnalyticsMetric.vue'
import AnalyticsEmptyState from '@/Components/Analytics/AnalyticsEmptyState.vue'
import Alert from '@/Components/Util/Alert.vue'

const props = defineProps({
  data: {
    type: Object,
    required: true
  },
  isLoading: {
    type: Boolean,
    required: true
  }
})

const getMetricCount = value => {
  return props.data.metrics?.[value] ?? 0
}

const getAudienceData = value => {
  return props.data.audience?.[value] ?? []
}
</script>
<template>
  <div class="mt-base">
    <Alert v-if="data.tier === 'free'" variant="warning" :closeable="false" class="mb-base">
      <div>You are using Free Tier X API. Reports may be limited.</div>
      <a href="https://developer.twitter.com/en/portal/dashboard" target="_blank" class="underline"
        >Upgrade X API Tier</a
      >
    </Alert>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-s">
      <AnalyticsMetric
        label="Likes"
        tooltip="The number of times your posts were liked"
        :value="getMetricCount('likes')"
        size="primary"
      />
      <AnalyticsMetric
        label="Retweets"
        tooltip="The number of times your posts have been retweeted"
        :value="getMetricCount('retweets')"
        size="primary"
      />
      <AnalyticsMetric
        label="Impressions"
        tooltip="The number of times people saw your posts"
        :value="getMetricCount('impressions')"
        size="primary"
      />
    </div>
    <Panel class="mt-s">
      <template #title>Audience</template>
      <template #description>The number of followers per day during the selected period</template>
      <ChartTrend
        v-if="getAudienceData('labels').length"
        label="Followers"
        :labels="getAudienceData('labels')"
        :aggregates="getAudienceData('values')"
      />
      <AnalyticsEmptyState v-else-if="!isLoading" message="No data available" />
    </Panel>
  </div>
</template>
