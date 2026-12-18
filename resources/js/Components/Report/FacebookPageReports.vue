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
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-s">
      <AnalyticsMetric
        label="Post Engagements"
        tooltip="The number of times people have engaged with your posts through reactions, comments, shares and more."
        :value="getMetricCount('page_post_engagements')"
        size="primary"
      />
      <AnalyticsMetric
        label="Views"
        tooltip="The number of times your content was played or displayed, including videos, posts, stories and ads."
        :value="getMetricCount('page_media_view')"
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
