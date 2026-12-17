<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import ChevronRightIcon from '@/Icons/ChevronRight.vue'
import ChevronLeftIcon from '@/Icons/ChevronLeft.vue'

const props = defineProps({
  meta: {
    type: Object,
    default: () => ({
      current_page: 1,
      from: 1,
      last_page: 1,
      per_page: 2,
      to: 1,
      total: 0,
      links: []
    })
  },
  links: {
    type: Object,
    default: () => ({
      first: null,
      last: null,
      next: null,
      prev: null
    })
  }
})

const linkClass = 'px-s py-xs rounded-default leading-4'

const formattedLinks = computed(() => {
  const links = props.meta.links
  const lastIndex = links.length - 1
  const hasArrows = links.length > 2

  return links.map((link, index) => {
    let component = null

    if (hasArrows && index === 0) {
      component = ChevronLeftIcon
    } else if (hasArrows && index === lastIndex) {
      component = ChevronRightIcon
    }

    return {
      active: link.active,
      url: link.url,
      label: link.label.replace('&laquo; ', '').replace(' &raquo;', ''),
      component
    }
  })
})
</script>
<template>
  <div class="bg-surface border border-border-light-neutral rounded-default p-s w-fit">
    <div class="flex flex-wrap items-center space-x-1">
      <template v-for="(link, index) in formattedLinks">
        <div
          v-if="link.url === null"
          :key="index"
          :class="[linkClass, { 'px-0!': link.label === '...', 'px-xs!': link.component }]"
          class="text-fg-neutral-secondary"
        >
          <template v-if="link.component">
            <component :is="link.component" />
          </template>
          <template v-else>{{ link.label }}</template>
        </div>
        <Link
          v-else
          :key="`link-${index}`"
          disabled
          class="transition-colors ease-in-out duration-200"
          :class="[
            linkClass,
            {
              'bg-primary-500 text-primary-context': link.active,
              'hover:text-primary-500 focus:text-primary-500': !link.active,
              'px-xs!': link.component
            }
          ]"
          :href="link.url"
        >
          <template v-if="link.component">
            <component :is="link.component" />
          </template>
          <template v-else>{{ link.label }}</template>
        </Link>
      </template>
    </div>
  </div>
</template>
