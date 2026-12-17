<script setup>
import Panel from '@/Components/Surface/Panel.vue'
import ChartTrend from '@/Components/Chart/ChartTrend.vue'
import AnalyticsMetric from '@/Components/Analytics/AnalyticsMetric.vue'
import AnalyticsEmptyState from '@/Components/Analytics/AnalyticsEmptyState.vue'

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
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-s">
      <AnalyticsMetric
        label="Likes"
        tooltip="The number of likes on your posts"
        :value="getMetricCount('likes')"
        size="primary"
      />
      <AnalyticsMetric
        label="Reposts"
        tooltip="The number of times your posts have been reposted"
        :value="getMetricCount('reposts')"
        size="primary"
      />
      <AnalyticsMetric
        label="Replies"
        tooltip="The number of replies to your posts"
        :value="getMetricCount('replies')"
        size="primary"
      />
      <AnalyticsMetric
        label="Quotes"
        tooltip="The number of times your posts have been quoted"
        :value="getMetricCount('quotes')"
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
