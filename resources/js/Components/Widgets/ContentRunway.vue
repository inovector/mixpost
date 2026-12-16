<script setup>
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import debounce from 'lodash/debounce'
import Panel from '@/Components/Surface/Panel.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import AccountSelectList from '@/Components/Account/AccountSelectList.vue'
import Preloader from '@/Components/Util/Preloader.vue'
import ShareIcon from '@/Icons/ShareMini.vue'

const props = defineProps({
  runway: {
    type: Object,
    required: true
  }
})

const page = usePage()

const accounts = computed(() => page.props.accounts || [])

const isLoadingAccounts = ref(false)
const isReloading = ref(false)

// The picker lives in the URL rather than in local state: the widget loads deferred, so a
// selection kept only in the component would arrive too late to shape the first request.
const readSelection = () => {
  const ids = []

  new URLSearchParams(window.location.search).forEach((value, key) => {
    if (!key.startsWith('runway_accounts')) {
      return
    }

    const id = Number(value)

    if (id) {
      ids.push(id)
    }
  })

  return ids
}

const selected = ref(readSelection())

const loadAccounts = () => {
  if (isLoadingAccounts.value || page.props.accounts) {
    return
  }

  isLoadingAccounts.value = true

  router.reload({
    only: ['accounts'],
    async: true,
    onFinish: () => {
      isLoadingAccounts.value = false
    }
  })
}

const reload = debounce(() => {
  router.get(
    route('mixpost.dashboard'),
    selected.value.length ? { runway_accounts: selected.value } : {},
    {
      only: ['runway'],
      preserveState: true,
      preserveScroll: true,
      replace: true,
      async: true,
      onStart: () => (isReloading.value = true),
      onFinish: () => (isReloading.value = false)
    }
  )
}, 400)

const updateSelection = ids => {
  selected.value = ids
  reload()
}

const plural = (count, one, many) => (count === 1 ? one : many.replace(':count', count))

const isFirstRun = computed(() => !props.runway.has_history)

const daysLabel = computed(() => {
  const count = props.runway.runway_days

  if (isFirstRun.value) {
    return 'Plan your first post'
  }

  if (count === 0) {
    return 'Out of content'
  }

  return plural(count, '1 day of content left', ':count days of content left')
})

// Three days is the point where a gap stops being something you can fix this afternoon.
const tone = computed(() => {
  if (isFirstRun.value) {
    return { text: 'text-fg-neutral-primary', bar: 'bg-primary-500' }
  }

  if (props.runway.runway_days === 0) {
    return { text: 'text-fg-error', bar: 'bg-fg-error' }
  }

  if (props.runway.runway_days < 3) {
    return { text: 'text-fg-warning', bar: 'bg-fg-warning' }
  }

  return { text: 'text-fg-neutral-primary', bar: 'bg-primary-500' }
})

const maxCount = computed(() => Math.max(...props.runway.days.map(day => day.count), 1))

const barHeight = day => {
  if (!day.count) {
    return '10%'
  }

  return `${Math.max(25, Math.round((day.count / maxCount.value) * 100))}%`
}
</script>
<template>
  <Panel fill>
    <template #title>Content runway</template>
    <template #description>Days ahead that already have a post waiting, over the next two weeks.</template>

    <template #action>
      <Dropdown
        width-classes="w-72"
        placement="bottom-end"
        :closeable-on-content="false"
        @open="loadAccounts"
      >
        <template #trigger>
          <PureButton size="xs">
            <template #icon>
              <ShareIcon class="w-4! h-4!" />
            </template>
            {{
              selected.length ? plural(selected.length, '1 account', ':count accounts') : 'All accounts'
            }}
          </PureButton>
        </template>

        <template #content>
          <div v-if="isLoadingAccounts" class="relative h-24">
            <Preloader />
          </div>

          <AccountSelectList
            v-else
            :model-value="selected"
            :accounts="accounts"
            @update:model-value="updateSelection"
          />
        </template>
      </Dropdown>
    </template>

    <div :class="{ 'opacity-50 transition-opacity': isReloading }">
      <p :class="tone.text" class="text-lg font-semibold">{{ daysLabel }}</p>
      <p v-if="isFirstRun" class="mt-xxs text-sm text-fg-neutral-secondary">
        Schedule a few posts and this fills up with the days you have covered.
      </p>

      <div class="mt-base h-16 flex items-end gap-xxs">
        <div
          v-for="day in runway.days"
          :key="day.date"
          v-tooltip="`${day.label} · ${plural(day.count, '1 post', ':count posts')}`"
          class="flex-1 h-full flex items-end"
        >
          <span
            :class="day.count ? tone.bar : 'bg-container-neutral-strong'"
            :style="{ height: barHeight(day) }"
            class="w-full rounded-default"
          />
        </div>
      </div>
    </div>

    <div class="mt-base flex items-center justify-between gap-xs">
      <span class="text-sm text-fg-neutral-secondary">
        {{ plural(runway.total, '1 post scheduled', ':count posts scheduled') }}
      </span>

      <PrimaryButton size="sm" :href="route('mixpost.posts.create')">Create a post</PrimaryButton>
    </div>
  </Panel>
</template>
