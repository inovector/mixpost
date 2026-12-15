<script setup>
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import PlusIcon from '@/Icons/PlusMini.vue'
import HomeIcon from '@/Icons/Home.vue'
import DocumentTextIcon from '@/Icons/DocumentText.vue'
import CalendarIcon from '@/Icons/Calendar.vue'
import PhotoIcon from '@/Icons/Photo.vue'

const page = usePage()

// The composer has an action bar of its own along the bottom edge.
const isVisible = computed(() => page.component !== 'Posts/CreateEdit')

const items = [
  {
    route: 'mixpost.dashboard',
    component: 'Dashboard',
    label: 'Dashboard',
    icon: HomeIcon
  },
  {
    route: 'mixpost.posts.index',
    component: 'Posts/Index',
    label: 'Posts',
    icon: DocumentTextIcon
  },
  {
    route: 'mixpost.calendar',
    component: 'Calendar',
    label: 'Calendar',
    icon: CalendarIcon
  },
  {
    route: 'mixpost.media.index',
    component: 'Media',
    label: 'Media',
    icon: PhotoIcon
  }
]
</script>
<template>
  <nav
    v-if="isVisible"
    class="md:hidden shrink-0 flex items-center px-xs pt-xs pb-[max(var(--spacing-xs),env(safe-area-inset-bottom))] surface-navigation border-t border-border"
  >
    <Link
      v-for="item in items"
      :key="item.route"
      :href="route(item.route)"
      class="flex-1 min-w-0 flex flex-col items-center gap-xxs text-xs font-medium transition-colors ease-in-out duration-200"
      :class="
        page.component === item.component
          ? 'text-primary-500'
          : 'text-fg-neutral-secondary hover:text-fg-neutral-primary'
      "
    >
      <component :is="item.icon" />
      <span class="max-w-full truncate">{{ item.label }}</span>
    </Link>

    <div class="flex-1 self-stretch flex justify-center">
      <PrimaryButton
        :href="route('mixpost.posts.create')"
        aria-label="New post"
        class="h-full min-h-0! aspect-square px-0! justify-center rounded-full!"
      >
        <template #icon>
          <PlusIcon />
        </template>
      </PrimaryButton>
    </div>
  </nav>
</template>
