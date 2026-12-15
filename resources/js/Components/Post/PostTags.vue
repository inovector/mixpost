<script setup>
import { computed, ref } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import difference from 'lodash/difference'
import first from 'lodash/first'
import random from 'lodash/random'
import usePost from '@/Composables/usePost'
import { decomposeString } from '@/helpers'
import { COLOR_PALLET_LIST } from '@/Constants/ColorPallet'
import Tag from '@/Components/DataDisplay/Tag.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import GhostButton from '@/Components/Button/GhostButton.vue'
import Input from '@/Components/Form/Input.vue'
import Preloader from '@/Components/Util/Preloader.vue'
import PlusIcon from '@/Icons/PlusMini.vue'
import TagIcon from '@/Icons/TagMini.vue'

const props = defineProps({
  items: {
    type: Array,
    default: () => []
  }
})

const emit = defineEmits(['update'])

const { editAllowed } = usePost()

const searchText = ref('')
const isLoading = ref(false)

const page = usePage()

const tags = computed(() => {
  return page.props.tags || []
})

// The picker is the only thing on the page that reads the whole list, so the page is served
// without it and it is fetched the first time the picker opens.
const load = () => {
  if (page.props.tags || isLoading.value) {
    return
  }

  isLoading.value = true

  router.reload({
    only: ['tags'],
    // The composer keeps saving itself while the panel loads, and neither request has any
    // business cancelling the other.
    async: true,
    onFinish: () => {
      isLoading.value = false
    }
  })
}

const availableTags = computed(() => {
  return tags.value.filter(tag => {
    const search = decomposeString(tag.name)
      .toLocaleLowerCase()
      .includes(searchText.value.toLocaleLowerCase())

    return !props.items.some(item => item.id === tag.id) && search
  })
})

// Whether what is typed already names a label, selected or not — then Enter picks it rather than
// creating a second one, and there is nothing to offer creating.
const matchesExisting = computed(() => {
  const typed = decomposeString(searchText.value).toLocaleLowerCase()

  return tags.value.some(tag => decomposeString(tag.name).toLocaleLowerCase() === typed)
})

const select = (tag, $event = null) => {
  if (!$event || ($event && !$event.target.closest('.tag-actions'))) {
    emit('update', [...props.items.slice(0), ...[tag]])
  }
}

const remove = tag => {
  emit(
    'update',
    props.items.filter(item => item.id !== tag.id)
  )
}

const store = () => {
  if (isLoading.value) {
    return
  }

  if (!searchText.value) {
    return
  }

  // Avoid duplicate tags with the same name
  if (
    availableTags.value.length === 1 &&
    searchText.value &&
    decomposeString(searchText.value) === decomposeString(availableTags.value[0].name)
  ) {
    searchText.value = ''
    select(availableTags.value[0])
    return
  }

  const pickRandomColor = () => {
    const colorList = COLOR_PALLET_LIST()

    const nonUsedColors = difference(
      colorList,
      tags.value.map(tag => tag.hex_color)
    )

    if (!nonUsedColors.length) {
      return colorList[random(0, colorList.length - 1)]
    }

    return nonUsedColors[random(0, nonUsedColors.length - 1)]
  }

  router.post(
    route('mixpost.tags.store'),
    {
      name: searchText.value,
      hex_color: pickRandomColor()
    },
    {
      // The redirect lands back on the composer, which only needs its tag list refreshed, and the
      // page it is written on must survive the round trip.
      only: ['tags'],
      preserveState: true,
      preserveScroll: true,
      onStart() {
        isLoading.value = true
      },
      onSuccess() {
        searchText.value = ''
        select(first(tags.value))
      },
      onFinish() {
        isLoading.value = false
      }
    }
  )
}
</script>
<template>
  <div class="flex flex-wrap items-center gap-xs">
    <div v-for="item in items" :key="item.id">
      <Tag :item="item" :removable="editAllowed" size="md" @remove="remove(item)" />
    </div>

    <!-- Picking a label keeps the picker open, so several can be added in one go and each lands in
         the list behind it straight away. -->
    <Dropdown
      v-if="editAllowed"
      placement="bottom-start"
      width-classes="w-72"
      :closeable-on-content="false"
      nested-poppers
      autofocus
      class="flex"
      @open="load"
    >
      <template #trigger>
        <GhostButton
          v-if="items.length"
          v-tooltip="'Add label'"
          aria-label="Add label"
          size="sm"
        >
          <template #icon>
            <PlusIcon />
          </template>
        </GhostButton>

        <GhostButton v-else size="sm" class="-ms-s">
          <template #icon>
            <TagIcon />
          </template>
          Add label
        </GhostButton>
      </template>

      <template #header>
        <Input
          v-model="searchText"
          type="text"
          placeholder="Search or create label"
          size="sm"
          autofocus
          class="w-full"
          @keyup.enter="store"
        />
      </template>

      <template #content>
        <div class="relative">
          <Preloader v-if="isLoading" :opacity="50" />

          <div v-if="availableTags.length" class="max-h-72 overflow-y-auto">
            <template v-for="item in availableTags" :key="item.id">
              <DropdownItem
                as="div"
                tabindex="0"
                role="button"
                class="cursor-pointer focus:outline-hidden focus-visible:bg-container-neutral"
                @click="select(item, $event)"
                @keydown.enter.prevent="select(item, $event)"
                @keydown.space.prevent="select(item, $event)"
              >
                <Tag :item="item" :removable="false" />
              </DropdownItem>
            </template>
          </div>

          <div v-else-if="!searchText && !isLoading" class="p-s text-sm text-fg-neutral-secondary">
            No labels found
          </div>

          <!-- Enter in the field does the same; the row says so, and is the way to do it on a touch
               keyboard, where Enter is not where anyone looks for "create". -->
          <DropdownItem
            v-if="searchText.trim() && !matchesExisting"
            as="button"
            class="focus:outline-hidden focus-visible:bg-container-neutral"
            @click="store"
          >
            <template #icon>
              <PlusIcon />
            </template>
            <span class="min-w-0 truncate">Create "{{ searchText.trim() }}"</span>
          </DropdownItem>
        </div>
      </template>
    </Dropdown>
  </div>
</template>
