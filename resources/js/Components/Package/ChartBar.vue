<script setup>
import { onBeforeUnmount, onMounted, ref, toRaw, watch } from 'vue'
import {
  Chart,
  BarController,
  LineController,
  LineElement,
  PointElement,
  BarElement,
  CategoryScale,
  LinearScale,
  Legend,
  Tooltip
} from 'chart.js'

import zoomPlugin from 'chartjs-plugin-zoom'
import useTheme from '../../Composables/useTheme'
import useAppearance from '../../Composables/useAppearance'

Chart.register(
  BarController,
  LineController,
  PointElement,
  LineElement,
  BarElement,
  CategoryScale,
  LinearScale,
  Legend,
  Tooltip,
  zoomPlugin
)

const props = defineProps({
  data: {
    type: Object,
    required: true
  },
  legend: {
    type: Boolean,
    default: false
  },
  valueSuffix: {
    type: String,
    default: ''
  }
})

const dom = ref()
const chartRef = ref(null)
const zoomed = ref(false)

const resetZoom = () => {
  if (!chartRef.value) {
    return
  }

  chartRef.value.resetZoom()
  zoomed.value = false
}

const theme = useTheme()

// The chart paints its colors onto a canvas once, so a switch of appearance needs a redraw.
const { appearance } = useAppearance()

watch(appearance, () => createChart(false))

const createChart = (animate = true) => {
  const existing = toRaw(chartRef.value)
  if (existing) {
    existing.destroy()
    chartRef.value = null
  }

  if (!dom.value) return

  const maxPoints = Math.max(
    ...props.data.datasets
      .filter(ds => ds.type === 'line')
      .map(ds => ds.data?.filter(v => v !== null).length ?? 0),
    0
  )
  const pointRadius = maxPoints > 0 && maxPoints <= 3 ? 4 : 0

  const chrome = theme.getChartChromeColors()

  chartRef.value = new Chart(dom.value.getContext('2d'), {
    type: 'bar',
    data: {
      labels: props.data.labels,
      datasets: props.data.datasets
    },
    options: {
      animation: animate ? undefined : false,
      maintainAspectRatio: false,
      responsive: true,
      barPercentage: 0.75,
      elements: {
        point: {
          radius: pointRadius,
          hoverRadius: 4
        },
        line: {
          tension: 0.3
        },
        bar: {
          borderRadius: 4
        }
      },
      interaction: {
        intersect: false,
        mode: 'index'
      },
      plugins: {
        legend: {
          display: props.legend,
          position: 'bottom',
          onClick(event, item, legend) {
            const chart = legend.chart
            const visibleCount = chart.data.datasets.filter((_, index) =>
              chart.isDatasetVisible(index)
            ).length

            if (visibleCount === 1 && chart.isDatasetVisible(item.datasetIndex)) return

            Chart.defaults.plugins.legend.onClick.call(this, event, item, legend)
          },
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            padding: 16,
            color: chrome.label
          }
        },
        zoom: {
          pan: {
            enabled: true,
            mode: 'x',
            modifierKey: 'ctrl'
          },
          zoom: {
            drag: {
              enabled: true
            },
            mode: 'x',
            onZoomComplete: () => (zoomed.value = true)
          }
        },
        tooltip: {
          position: 'nearest',
          yAlign: 'center',
          xAlign: 'right',
          caretPadding: 8,
          backgroundColor: getComputedStyle(document.documentElement).getPropertyValue('--color-primary-800').trim(),
          titleSpacing: 4,
          bodySpacing: 8,
          padding: 20,
          displayColors: false,
          callbacks: {
            title(items) {
              if (!items.length) return ''
              const idx = items[0].dataIndex
              const labels = items[0].chart.data.labels
              let label = labels[idx]

              if (/^\d+$/.test(label)) {
                for (let i = idx - 1; i >= 0; i--) {
                  const match = labels[i].match(/^(\p{L}+)\s/u)
                  if (match) {
                    label = `${match[1]} ${label}`
                    break
                  }
                }
              }

              return label
            },
            label(context) {
              const label = context.dataset.label || ''
              let value = context.raw

              if (typeof value === 'number') {
                value = Math.abs(value)
                value = new Intl.NumberFormat().format(value)
              }

              return label
                ? `${label}: ${value}${props.valueSuffix}`
                : `${value}${props.valueSuffix}`
            }
          }
        }
      },
      scales: {
        y: {
          ticks: {
            color: chrome.label,
            precision: 0,
            callback: value => `${value}${props.valueSuffix}`
          },
          position: 'left',
          beginAtZero: false,
          grid: {
            color: chrome.grid
          }
        },
        y1: {
          display: props.data.datasets.some(ds => ds.yAxisID === 'y1'),
          ticks: {
            color: chrome.label,
            precision: 0
          },
          position: 'right',
          beginAtZero: false,
          grid: {
            drawOnChartArea: false
          }
        },
        x: {
          ticks: {
            autoSkip: true,
            maxRotation: 0,
            color: chrome.label
          },
          grid: {
            borderColor: chrome.axis,
            borderDash: [5, 5],
            zeroLineColor: chrome.axis,
            zeroLineBorderDash: [5, 5]
          }
        }
      }
    }
  })
}

onMounted(() => createChart(!window.__staleNav))

onBeforeUnmount(() => {
  const chart = toRaw(chartRef.value)

  if (chart) {
    chart.destroy()
    chartRef.value = null
  }
})

watch(
  () => props.data,
  () => createChart(),
  { deep: true }
)
</script>
<template>
  <div>
    <div class="relative">
      <canvas
        ref="dom"
        style="position: relative; max-height: 300px; width: 100%; max-width: 100%"
      ></canvas>
    </div>
    <div class="text-right mt-4">
      <small class="text-fg-neutral-secondary text-sm">You can drag the chart to zoom.</small>
      <button
        v-if="zoomed"
        class="ml-xs text-sm hover:text-primary-500 transition-colors ease-in-out duration-200"
        @click="resetZoom"
      >
        Reset zoom
      </button>
    </div>
  </div>
</template>
