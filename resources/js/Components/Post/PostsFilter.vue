<script setup>
import { computed, nextTick, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import VerticallyScrollableContent from '@/Components/Surface/VerticallyScrollableContent.vue'
import CollapsibleGroup from '@/Components/Surface/CollapsibleGroup.vue'
import TagSelectList from '@/Components/Tag/TagSelectList.vue'
import AccountSelectList from '@/Components/Account/AccountSelectList.vue'
import SearchInput from '@/Components/Util/SearchInput.vue'
import useCollapsedGroups from '@/Composables/useCollapsedGroups'
import FunnelIcon from '@/Icons/FunnelMini.vue'
import MagnifyingGlassMini from '@/Icons/MagnifyingGlassMini.vue'
import XMarkMini from '@/Icons/XMarkMini.vue'
import ChevronDownMini from '@/Icons/ChevronDownMini.vue'
import ChevronUpMini from '@/Icons/ChevronUpMini.vue'

const props = defineProps({
  modelValue: {
    type: Object,
    required: true
  }
})

const emit = defineEmits(['update:modelValue'])

const GROUPS = ['tags', 'accounts']

const { allCollapsed, isOpen, setOpen, toggleAll } = useCollapsedGroups(
  'mixpost_posts_filter_collapsed_groups',
  GROUPS
)

const page = usePage()

// Below sm the field is folded into a button, so the nav row keeps its room for the tabs; opened,
// it lays over the whole row. A keyword still in effect keeps it open.
const searchField = ref(null)
const isSearchOpen = ref(false)
const isSearchShown = computed(() => isSearchOpen.value || !!props.modelValue.keyword)

const openSearch = async () => {
  isSearchOpen.value = true
  await nextTick()
  searchField.value?.querySelector('input')?.focus()
}

const closeSearch = () => {
  isSearchOpen.value = false
  props.modelValue.keyword = ''
}

const accounts = computed(() => {
  return page.props.accounts || []
})

const tags = computed(() => {
  return page.props.tags || []
})

const total = computed(() => {
  return props.modelValue.tags.length + props.modelValue.accounts.length
})

const clear = () => {
  emit(
    'update:modelValue',
    Object.assign(props.modelValue, {
      keyword: '',
      tags: [],
      accounts: []
    })
  )
}
</script>
<template>
  <div class="min-w-0 flex items-center">
    <TertiaryButton
      v-if="!isSearchShown"
      v-tooltip="'Search'"
      aria-label="Search"
      size="sm"
      class="sm:hidden mr-xs"
      @click="openSearch"
    >
      <template #icon>
        <MagnifyingGlassMini />
      </template>
    </TertiaryButton>

    <div
      ref="searchField"
      :class="
        isSearchShown
          ? 'absolute inset-0 z-10 px-base flex items-center gap-xs bg-container-neutral-solid'
          : 'hidden'
      "
      class="sm:static sm:z-auto sm:px-0 sm:flex sm:bg-transparent mr-xs"
    >
      <SearchInput v-model="modelValue.keyword" size="sm" class="flex-1 min-w-0" />

      <PureButton
        v-if="!modelValue.keyword"
        v-tooltip="'Close'"
        aria-label="Close"
        class="sm:hidden shrink-0"
        @click="closeSearch"
      >
        <template #icon>
          <XMarkMini />
        </template>
      </PureButton>
    </div>

    <Dropdown width-classes="w-80" placement="bottom-end" :closeable-on-content="false">
      <template #trigger>
        <PrimaryButton size="sm" :hidden-text-on-small-screen="true">
          <template #icon>
            <FunnelIcon />
          </template>
          <span
            >Filters
            <span
              v-if="total"
              class="px-xs rounded-default bg-surface text-fg-neutral-primary font-bold"
              >{{ total }}</span
            ></span
          >
        </PrimaryButton>
      </template>

      <template #header>
        <div class="flex items-center justify-between gap-s">
          <span class="text-sm font-medium text-fg-neutral-primary">Filters</span>

          <div class="flex items-center gap-s">
            <PureButton v-if="total" class="text-sm" @click="clear">
              <template #icon>
                <XMarkMini class="w-4! h-4!" />
              </template>
              Clear filter
            </PureButton>

            <PureButton
              v-tooltip="allCollapsed ? 'Expand all' : 'Collapse all'"
              :aria-label="allCollapsed ? 'Expand all' : 'Collapse all'"
              @click="toggleAll"
            >
              <template #icon>
                <component :is="allCollapsed ? ChevronDownMini : ChevronUpMini" class="w-4! h-4!" />
              </template>
            </PureButton>
          </div>
        </div>
      </template>

      <template #content>
        <VerticallyScrollableContent>
          <CollapsibleGroup
            title="Labels"
            :open="isOpen('tags')"
            @update:open="setOpen('tags', $event)"
          >
            <TagSelectList v-model="modelValue.tags" :tags="tags" :scrollable="false" />
          </CollapsibleGroup>

          <CollapsibleGroup
            title="Accounts"
            :open="isOpen('accounts')"
            @update:open="setOpen('accounts', $event)"
          >
            <AccountSelectList
              v-model="modelValue.accounts"
              :accounts="accounts"
              :scrollable="false"
              class="pb-s"
            />
          </CollapsibleGroup>
        </VerticallyScrollableContent>
      </template>
    </Dropdown>
  </div>
</template>
