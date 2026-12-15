<script setup>
import { computed, ref } from 'vue'
import { MEDIA_SORTS, MEDIA_TYPES } from '@/Composables/useMediaFilters'
import SearchInput from '@/Components/Util/SearchInput.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownSelect from '@/Components/Dropdown/DropdownSelect.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import Checkbox from '@/Components/Form/Checkbox.vue'
import MagnifyingGlassMini from '@/Icons/MagnifyingGlassMini.vue'
import FunnelIcon from '@/Icons/FunnelMini.vue'
import XMarkMini from '@/Icons/XMarkMini.vue'
import BarsArrowDown from '@/Icons/BarsArrowDownMini.vue'
import BarsArrowUp from '@/Icons/BarsArrowUpMini.vue'

const props = defineProps({
  keyword: {
    type: String,
    required: true
  },
  filters: {
    type: Object,
    required: true
  },
  collapsibleSearch: {
    type: Boolean,
    default: false
  }
})

defineEmits(['update:keyword'])

// A collapsible field folds into a button; a keyword still in effect keeps it open.
const isSearchOpen = ref(false)
const isSearchShown = computed(
  () => !props.collapsibleSearch || isSearchOpen.value || !!props.keyword
)

const closeSearchWhenEmpty = () => {
  if (props.keyword) {
    return
  }

  isSearchOpen.value = false
}

const TYPE_LABELS = {
  image: 'Images',
  gif: 'GIFs',
  video: 'Videos'
}

const SORT_LABELS = {
  newest: 'Newest first',
  oldest: 'Oldest first',
  name: 'Name (A-Z)',
  size: 'Largest first'
}

// The arrow says which end of the order comes first.
const SORT_ICONS = {
  newest: BarsArrowDown,
  oldest: BarsArrowUp,
  name: BarsArrowUp,
  size: BarsArrowDown
}

const total = computed(() => props.filters.types.length)

const clear = () => {
  props.filters.types = []
}
</script>
<template>
  <div class="flex items-center justify-end gap-s">
    <SearchInput
      v-if="isSearchShown"
      :model-value="keyword"
      placeholder="Search by name"
      :autofocus="collapsibleSearch"
      size="sm"
      class="flex-1 min-w-0 sm:flex-none sm:w-56"
      @update:model-value="$emit('update:keyword', $event)"
      @focusout="closeSearchWhenEmpty"
    />

    <TertiaryButton
      v-else
      v-tooltip="'Search'"
      aria-label="Search"
      size="sm"
      @click="isSearchOpen = true"
    >
      <template #icon>
        <MagnifyingGlassMini />
      </template>
    </TertiaryButton>

    <Dropdown width-classes="w-72" placement="bottom-end" :closeable-on-content="false">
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

          <PureButton v-if="total" class="text-sm" @click="clear">
            <template #icon>
              <XMarkMini class="w-4! h-4!" />
            </template>
            Clear filter
          </PureButton>
        </div>
      </template>

      <template #content>
        <div class="p-s">
          <div class="mb-xs text-xs font-medium text-fg-neutral-secondary">Type</div>

          <div class="flex flex-col gap-xs">
            <label
              v-for="type in MEDIA_TYPES"
              :key="type"
              class="flex items-center gap-xs cursor-pointer"
            >
              <Checkbox
                :checked="filters.types"
                :value="type"
                @update:checked="filters.types = $event"
              />
              <span class="text-sm text-fg-neutral-primary">{{ TYPE_LABELS[type] }}</span>
            </label>
          </div>
        </div>
      </template>
    </Dropdown>

    <DropdownSelect
      size="sm"
      placement="bottom-end"
      :label="SORT_LABELS[filters.sort]"
      aria-label="Sort by"
      hidden-label-on-small-screen
    >
      <template #icon>
        <component :is="SORT_ICONS[filters.sort]" />
      </template>

      <template #content>
        <div class="py-xs">
          <DropdownItem
            v-for="sort in MEDIA_SORTS"
            :key="sort"
            as="button"
            :is-active="filters.sort === sort"
            @click="filters.sort = sort"
          >
            <template #icon>
              <component :is="SORT_ICONS[sort]" />
            </template>

            {{ SORT_LABELS[sort] }}
          </DropdownItem>
        </div>
      </template>
    </DropdownSelect>
  </div>
</template>
