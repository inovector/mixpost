<script setup>
import { Link } from '@inertiajs/vue3'
import Panel from '@/Components/Surface/Panel.vue'
import Account from '@/Components/Account/Account.vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import PostStatus from '@/Components/Post/PostStatus.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import OverflowCount from '@/Components/DataDisplay/OverflowCount.vue'
import VerticallyScrollableContent from '@/Components/Surface/VerticallyScrollableContent.vue'
import PureButtonLink from '@/Components/Button/PureButtonLink.vue'
import CalendarIcon from '@/Icons/CalendarMini.vue'

defineProps({
  timeline: {
    type: Object,
    required: true
  }
})

// Same cap as the post list, so a post on many accounts never pushes the excerpt out of the row.
const visibleAccountsCount = 3
</script>
<template>
  <Panel fill>
    <template #title>Today & tomorrow</template>

    <template #action>
      <PureButtonLink size="xs" :href="route('mixpost.calendar')">
        <template #icon>
          <CalendarIcon />
        </template>
        Open the calendar
      </PureButtonLink>
    </template>

    <div class="flex flex-col gap-base">
      <div v-for="day in timeline.days" :key="day.date">
        <div class="flex items-baseline gap-xs">
          <h3 class="text-sm font-medium">{{ day.is_today ? 'Today' : 'Tomorrow' }}</h3>
          <span class="text-xs text-fg-neutral-secondary">{{ day.label }}</span>
        </div>

        <p v-if="!day.items.length" class="mt-xs text-sm text-fg-neutral-secondary">
          Nothing planned
        </p>

        <ul v-else class="mt-xs flex flex-col gap-xxs">
          <li v-for="item in day.items" :key="item.uuid">
            <!-- The accounts carry their own tooltips and overflow menu, so the row cannot be one
                 anchor around them: the link is a hit area they sit on top of. -->
            <div
              class="relative flex items-center gap-m rounded-default border border-border px-xs py-xs hover:bg-container-neutral transition-colors"
            >
              <Link
                :href="route('mixpost.posts.edit', { post: item.uuid })"
                :aria-label="item.excerpt || 'Empty post'"
                class="absolute inset-0 rounded-default focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-500"
              />

              <span class="shrink-0 w-14 text-sm tabular-nums text-fg-neutral-secondary">
                {{ item.time_label }}
              </span>

              <span class="min-w-0 flex-1 flex items-center gap-xs">
                <PostStatus :value="item.status" :show-name="false" class="relative shrink-0" />
                <span class="min-w-0 truncate text-sm">{{ item.excerpt }}</span>
              </span>

              <span class="relative shrink-0 flex items-center gap-m">
                <Account
                  v-for="account in item.accounts.slice(0, visibleAccountsCount)"
                  :key="account.id"
                  v-tooltip="account.name"
                  :img-url="account.image"
                  :provider="account.provider"
                  :name="account.name"
                  active
                  size="sm"
                />

                <Dropdown
                  v-if="item.accounts.length > visibleAccountsCount"
                  width-classes="w-64"
                  placement="bottom-end"
                >
                  <template #trigger>
                    <OverflowCount :count="item.accounts.length - visibleAccountsCount" />
                  </template>

                  <template #content>
                    <VerticallyScrollableContent>
                      <DropdownItem
                        v-for="account in item.accounts.slice(visibleAccountsCount)"
                        :key="account.id"
                        as="div"
                      >
                        <AccountLabel :account="account" />
                      </DropdownItem>
                    </VerticallyScrollableContent>
                  </template>
                </Dropdown>
              </span>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </Panel>
</template>
