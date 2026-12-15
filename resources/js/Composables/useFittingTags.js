import { computed, nextTick, ref, watch } from 'vue'

// A label's width depends only on its name, so one measurement serves every row that shows it and
// every row that renders later.
const widthCache = new Map()

// Every row's label column has the same fixed width, so it is read once for the whole list.
let availableWidth = 0

// The gap-xs between labels, and the room the "+N" trigger needs beside them.
const GAP = 8
const OVERFLOW_TRIGGER_WIDTH = 56

const countThatFits = widths => {
  const total = widths.reduce((sum, width) => sum + width, GAP * (widths.length - 1))

  if (total <= availableWidth) {
    return widths.length
  }

  const budget = availableWidth - OVERFLOW_TRIGGER_WIDTH
  let used = 0
  let count = 0

  for (const width of widths) {
    const next = used + (count ? GAP : 0) + width

    if (next > budget) {
      break
    }

    used = next
    count++
  }

  // A labelled row has to show a label, even where there is only room for part of its name.
  return Math.max(count, 1)
}

export default function useFittingTags(tags, containerRef) {
  const visibleCount = ref(tags.value.length)

  const applyFit = () => {
    visibleCount.value = countThatFits(tags.value.map(tag => widthCache.get(tag.name)))
  }

  const measure = () => {
    const container = containerRef.value

    if (!container) {
      return
    }

    availableWidth = container.clientWidth

    tags.value.forEach((tag, index) => {
      const element = container.children[index]

      if (element) {
        widthCache.set(tag.name, Math.ceil(element.getBoundingClientRect().width))
      }
    })

    applyFit()
  }

  const resolve = () => {
    if (tags.value.length < 2) {
      visibleCount.value = tags.value.length
      return
    }

    if (availableWidth && tags.value.every(tag => widthCache.has(tag.name))) {
      applyFit()
      return
    }

    // Deciding needs every label in the DOM at its natural width, so the row renders the lot for one
    // pass. It runs before the browser paints, so only the final shape is ever seen.
    visibleCount.value = tags.value.length
    nextTick(measure)
  }

  resolve()

  watch(tags, resolve)

  return {
    visibleTags: computed(() => tags.value.slice(0, visibleCount.value)),
    hiddenTags: computed(() => tags.value.slice(visibleCount.value))
  }
}
