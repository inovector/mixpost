<script setup>
import { computed } from 'vue'
import { Deferred, Head } from '@inertiajs/vue3'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import AttentionBar from '@/Components/Widgets/AttentionBar.vue'
import ContentRunway from '@/Components/Widgets/ContentRunway.vue'
import ConsistencyHeatmap from '@/Components/Widgets/ConsistencyHeatmap.vue'
import ScheduleTimeline from '@/Components/Widgets/ScheduleTimeline.vue'
import WidgetSkeleton from '@/Components/Widgets/WidgetSkeleton.vue'
import ProUpsell from '@/Components/Widgets/ProUpsell.vue'

const props = defineProps({
  attention: {
    type: Object,
    default: null
  },
  consistency: {
    type: Object,
    default: null
  },
  timeline: {
    type: Object,
    default: null
  },
  runway: {
    type: Object,
    default: null
  }
})

// The heatmap already counts every post of the last year; the Pro card opens from that number.
const publishedCount = computed(() => {
  if (!props.consistency) {
    return null
  }

  return props.consistency.weeks.reduce(
    (total, week) => week.days.reduce((sum, day) => sum + (day ? day.count : 0), total),
    0
  )
})
</script>
<template>
  <Head title="Home" />

  <div class="w-full mx-auto">
    <PageHeader title="Home" />

    <div class="w-full row-px row-py flex flex-col gap-base">
      <Deferred data="attention">
        <template #fallback><span /></template>

        <AttentionBar v-if="attention" :attention="attention" />
      </Deferred>

      <div class="grid grid-cols-1 gap-base lg:grid-cols-3">
        <div class="min-w-0 lg:col-span-2 flex flex-col">
          <Deferred data="runway">
            <template #fallback>
              <WidgetSkeleton />
            </template>

            <ContentRunway v-if="runway" :runway="runway" />
          </Deferred>
        </div>

        <div class="min-w-0 flex flex-col">
          <Deferred data="timeline">
            <template #fallback>
              <WidgetSkeleton :lines="4" />
            </template>

            <ScheduleTimeline v-if="timeline" :timeline="timeline" />
          </Deferred>
        </div>
      </div>

      <Deferred data="consistency">
        <template #fallback>
          <WidgetSkeleton :lines="2" />
        </template>

        <ConsistencyHeatmap v-if="consistency" :consistency="consistency" />
      </Deferred>

      <ProUpsell :published-count="publishedCount" />
    </div>
  </div>
</template>
