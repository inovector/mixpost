<script setup>
import { computed, ref } from 'vue'
import useFittingTags from '@/Composables/useFittingTags'
import usePostVersions from '@/Composables/usePostVersions'
import MediaFile from '@/Components/Media/MediaFile.vue'
import Tag from '@/Components/DataDisplay/Tag.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import OverflowCount from '@/Components/DataDisplay/OverflowCount.vue'
import Account from '@/Components/Account/Account.vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import PostItemActions from '@/Components/Post/PostItemActions.vue'
import PostStatus from '@/Components/Post/PostStatus.vue'
import VerticallyScrollableContent from '@/Components/Surface/VerticallyScrollableContent.vue'

const props = defineProps({
  item: {
    type: Object,
    required: true
  },
  filter: {
    type: Object,
    default: () => ({
      accounts: []
    })
  }
})

const emit = defineEmits(['open', 'onDelete'])

// Caps the avatars the way the labels area caps itself, so neither spills its column.
const visibleAccountsCount = 3

const tagsRef = ref(null)

const { visibleTags, hiddenTags } = useFittingTags(
  computed(() => props.item.tags),
  tagsRef
)

const { getOriginalVersion, getAccountVersion } = usePostVersions()

const content = computed(() => {
  if (!props.item.versions.length) {
    return {
      excerpt: '',
      media: null,
      media_count: 0
    }
  }

  let accounts = props.item.accounts

  if (props.filter.accounts.length) {
    accounts = accounts.filter(account => props.filter.accounts.includes(account.id))
  }

  const accountVersions = accounts.map(account => {
    const accountVersion = getAccountVersion(props.item.versions, account.id)

    return accountVersion
      ? accountVersion.content[0]
      : getOriginalVersion(props.item.versions).content[0]
  })

  const record = accountVersions.length ? accountVersions[0] : props.item.versions[0].content[0]

  return {
    excerpt: record.excerpt,
    media: record.media.length ? record.media[0] : null,
    media_count: record.media.length
  }
})

// A draft with nothing in it still takes a row, and a blank cell reads as a broken one.
const isEmpty = computed(() => !content.value.excerpt?.trim() && !content.value.media)

const date = computed(() => {
  if (props.item.status === 'SCHEDULED') {
    return props.item.scheduled_at.human
  }

  if (props.item.status === 'PUBLISHED') {
    return props.item.published_at.human
  }

  return null
})
</script>
<template>
  <li
    role="button"
    tabindex="0"
    class="group/row flex items-stretch w-max min-w-full cursor-pointer select-none hover:bg-container-neutral transition-colors ease-in-out duration-200"
    @click="emit('open')"
    @keydown.enter.self="emit('open')"
    @keydown.space.self.prevent="emit('open')"
  >
    <!-- Frozen from md: the columns below scroll underneath it, so it carries an opaque background
         that has to track the row's own hover. A phone is too narrow to freeze it, so there it is
         one screen wide and scrolls away with the rest. -->
    <div
      class="md:sticky start-0 z-10 grow shrink-0 w-screen md:w-[37rem] lg:w-[43rem] md:max-w-[min(70%,51rem)] flex items-center gap-s ps-base pe-l py-s bg-canvas group-hover/row:bg-container-neutral-solid transition-colors ease-in-out duration-200"
    >
      <div
        class="shrink-0 opacity-0 transition-opacity ease-in-out duration-200 group-hover/row:opacity-100 focus-within:opacity-100 has-checked:opacity-100 pointer-coarse:opacity-100"
        @click.stop
      >
        <slot name="checkbox" />
      </div>

      <div class="shrink-0 w-36 me-s sm:me-[2.25rem] flex flex-col justify-center gap-xxs">
        <PostStatus :value="item.status" class="shrink-0" />

        <!-- Indented by the status icon (size-3.5) and the gap after it, so the date starts under
             the status name and nothing sits under the icon. -->
        <span v-if="date" class="self-start ms-[calc(0.875rem+var(--spacing-xs))] text-xs whitespace-nowrap">{{
          date
        }}</span>
      </div>

      <div
        class="flex-1 min-w-0 text-sm text-left line-clamp-2 wrap-break-word"
        :class="{ 'text-fg-neutral-secondary italic': isEmpty }"
      >
        {{ isEmpty ? 'Empty post' : content.excerpt }}
      </div>
    </div>

    <!-- Its own column, so a row with a picture and a row without one start and end their text
         at the same place. The deck behind a multi-file thumbnail needs the extra 8px. -->
    <div class="shrink-0 w-24 flex items-center pe-l py-s">
      <div v-if="content.media" class="shrink-0 relative w-10 h-10">
        <template v-if="content.media_count > 1">
          <div
            class="absolute top-[8px] start-[8px] w-10 h-10 rounded-square bg-container-neutral-stronger"
          ></div>
          <div class="absolute top-[4px] start-[4px] w-10 h-10 rounded-square bg-pale-neutral"></div>
        </template>

        <MediaFile
          :media="content.media"
          img-height="xs"
          :img-width-full="false"
          :img-square="true"
          :show-caption="false"
          :zoomable="false"
        />
      </div>
    </div>

    <div class="shrink-0 w-[15rem] flex items-center gap-m pe-l py-s">
      <Account
        v-for="account in item.accounts.slice(0, visibleAccountsCount)"
        :key="account.id"
        v-tooltip="account.name"
        :provider="account.provider"
        :name="account.name"
        :img-url="account.image"
        :active="true"
        size="sm"
      />

      <Dropdown
        v-if="item.accounts.length > visibleAccountsCount"
        width-classes="w-64"
        placement="bottom-end"
        @click.stop
      >
        <template #trigger>
          <OverflowCount :count="item.accounts.length - visibleAccountsCount" />
        </template>

        <template #content>
          <VerticallyScrollableContent>
            <template
              v-for="account in item.accounts.slice(visibleAccountsCount)"
              :key="account.id"
            >
              <DropdownItem as="div">
                <AccountLabel :account="account" />
              </DropdownItem>
            </template>
          </VerticallyScrollableContent>
        </template>
      </Dropdown>
    </div>

    <!-- Last, so a long label name slides under the frozen menu instead of over the avatars. -->
    <div class="shrink-0 w-[17rem] flex items-center pe-l py-s">
      <div
        ref="tagsRef"
        class="flex-1 min-w-0 flex flex-nowrap items-center gap-xs overflow-hidden"
      >
        <Tag
          v-for="tag in visibleTags"
          :key="tag.id"
          :title="tag.name"
          :item="tag"
          class="shrink-0 max-w-full"
          :removable="false"
          :editable="false"
        />

        <div v-if="hiddenTags.length" class="shrink-0" @click.stop>
          <Dropdown width-classes="w-48" placement="bottom-end">
            <template #trigger>
              <OverflowCount :count="hiddenTags.length" />
            </template>

            <template #content>
              <VerticallyScrollableContent>
                <template v-for="tag in hiddenTags" :key="tag.id">
                  <DropdownItem as="div">
                    <Tag :item="tag" :removable="false" :editable="false" />
                  </DropdownItem>
                </template>
              </VerticallyScrollableContent>
            </template>
          </Dropdown>
        </div>
      </div>
    </div>

    <!-- Frozen too, so the menu stays reachable without scrolling the columns back. -->
    <div
      class="md:sticky end-0 z-10 ms-auto shrink-0 w-14 flex items-center justify-end pe-base py-s bg-canvas group-hover/row:bg-container-neutral-solid transition-colors ease-in-out duration-200"
    >
      <div
        class="opacity-0 transition-opacity ease-in-out duration-200 group-hover/row:opacity-100 focus-within:opacity-100 has-[.v-popper--shown]:opacity-100 pointer-coarse:opacity-100"
        @click.stop
      >
        <PostItemActions :item-id="item.id" @on-delete="emit('onDelete')" />
      </div>
    </div>
  </li>
</template>
