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

    <Panel>
      <template #title>Audience</template>
      <template #description>The number of members per day during the selected period</template>
      <ChartTrend
        v-if="getAudienceData('labels').length"
        label="Members"
        :labels="getAudienceData('labels')"
        :aggregates="getAudienceData('values')"
      />
      <AnalyticsEmptyState v-else-if="!isLoading" message="No data available" />
    </Panel>
  </div>
</template>
