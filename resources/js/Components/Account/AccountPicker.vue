<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import AccountSelectList from '@/Components/Account/AccountSelectList.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import GhostButton from '@/Components/Button/GhostButton.vue'
import OverflowCount from '@/Components/DataDisplay/OverflowCount.vue'
import PlusIcon from '@/Icons/PlusMini.vue'
import XMarkMini from '@/Icons/XMarkMini.vue'

const props = defineProps({
  modelValue: {
    required: true,
    type: Array
  },
  accounts: {
    required: true,
    type: Array
  },
  disabled: {
    type: Boolean,
    default: false
  },
  isSelectable: {
    type: Function,
    default: () => true
  },
  unselectableReason: {
    type: Function,
    default: () => ''
  }
})

const emit = defineEmits(['update:modelValue'])

const selectedAccounts = computed(() => {
  const selectedIds = new Set(props.modelValue)

  return props.accounts.filter(account => selectedIds.has(account.id))
})

// Collapsed, the chips are clipped to a single row. They all stay in the DOM so their positions can
// be measured — everything sitting below the first row is what the counter offers to reveal.
const chipsRow = ref(null)
const counter = ref(null)
const counterWidth = ref(0)
const expanded = ref(false)
const visibleCount = ref(Number.POSITIVE_INFINITY)

const hiddenCount = computed(() => Math.max(selectedAccounts.value.length - visibleCount.value, 0))

// The counter rides the end of the clipped row out of the flow, so the row has to keep that much
// space free for it — otherwise the chips would wrap right underneath it.
const counterSpace = computed(() =>
  !expanded.value && hiddenCount.value && counterWidth.value
    ? { paddingInlineEnd: `calc(${counterWidth.value}px + var(--spacing-xs))` }
    : null
)

const measureVisibleChips = () => {
  const chips = chipsRow.value?.querySelectorAll('[data-chip]')

  if (!chips?.length) {
    visibleCount.value = Number.POSITIVE_INFINITY
    return
  }

  counterWidth.value = counter.value?.offsetWidth || 0

  const firstRowTop = chips[0].offsetTop
  let count = 0

  for (const chip of chips) {
    if (chip.offsetTop > firstRowTop) {
      break
    }

    count++
  }

  visibleCount.value = count
}

let resizeObserver = null

const remove = accountId => {
  emit(
    'update:modelValue',
    props.modelValue.filter(item => item !== accountId)
  )
}

const confirmingClear = ref(false)

const clear = () => {
  emit('update:modelValue', [])
  confirmingClear.value = false
}

// Once everything fits on the row again there is nothing left to reveal, so the expanded state goes
// with it and the "show less" button never outlives its purpose.
watch(hiddenCount, count => {
  if (!count) {
    expanded.value = false
  }
})

watch([selectedAccounts, expanded], () => nextTick(measureVisibleChips))

onMounted(() => {
  measureVisibleChips()

  if (typeof ResizeObserver === 'undefined') {
    return
  }

  resizeObserver = new ResizeObserver(measureVisibleChips)
  resizeObserver.observe(chipsRow.value)
})

onBeforeUnmount(() => {
  resizeObserver?.disconnect()
})
</script>
<template>
  <div>
    <div
      ref="chipsRow"
      class="relative flex flex-wrap items-center gap-xs overflow-hidden"
      :class="{ 'max-h-13': !expanded }"
      :style="counterSpace"
    >
      <template v-for="(account, index) in selectedAccounts" :key="account.id">
        <span
          data-chip
          :inert="index >= visibleCount || null"
          class="group relative inline-flex items-center p-xs bg-container-neutral rounded-default"
        >
          <AccountLabel :account="account" class="max-w-[10rem]" />

          <button
            v-if="!disabled"
            v-tooltip="'Remove'"
            type="button"
            class="absolute inset-y-0 right-0 inline-flex items-center pl-xxs pr-xs bg-container-neutral-solid rounded-default text-fg-neutral-secondary opacity-0 group-hover:opacity-100 focus:opacity-100 hover:text-fg-danger transition ease-in-out duration-200"
            @click="remove(account.id)"
          >
            <XMarkMini class="w-4! h-4!" />
          </button>
        </span>
      </template>

      <!-- Expanded, the button trails the last chip so it reads as the tail of the list. Collapsed,
           it is pinned to the end of the only row left on show. -->
      <PureButton v-if="expanded" size="sm" @click="expanded = false">Show less</PureButton>

      <div
        v-else-if="hiddenCount"
        ref="counter"
        class="absolute top-0 end-0 flex h-13 items-center"
      >
        <OverflowCount :count="hiddenCount" size="sm" @click="expanded = true" />
      </div>
    </div>

    <!-- The controls sit on their own row below the chips: the chips then wrap across the full
         width, and the trigger keeps the same spot no matter how many of them are selected. -->
    <div
      v-if="!disabled"
      class="flex items-center -ms-s"
      :class="{ 'mt-xs': selectedAccounts.length }"
    >
      <Dropdown width-classes="w-80" :closeable-on-content="false" autofocus>
        <template #trigger>
          <GhostButton size="sm">
            <template #icon>
              <PlusIcon class="w-4! h-4!" />
            </template>
            {{ selectedAccounts.length ? 'Add accounts' : 'Select accounts' }}
          </GhostButton>
        </template>

        <template #content>
          <div v-if="!accounts.length" class="p-base text-center">
            <p class="font-medium">No accounts yet</p>

            <p class="mt-xxs text-sm text-fg-neutral-secondary">
              Connect a social account to start posting.
            </p>

            <PrimaryButton :href="route('mixpost.accounts.index')" size="sm" class="mt-s">
              Connect account
            </PrimaryButton>
          </div>

          <AccountSelectList
            v-else
            :model-value="modelValue"
            :accounts="accounts"
            :is-selectable="isSelectable"
            :unselectable-reason="unselectableReason"
            :autofocus="true"
            @update:model-value="$emit('update:modelValue', $event)"
          />
        </template>
      </Dropdown>

      <PureButton
        v-if="selectedAccounts.length"
        size="sm"
        destructive-on-hover
        @click="confirmingClear = true"
      >
        Clear selection
      </PureButton>
    </div>

    <ConfirmationModal :show="confirmingClear" variant="danger" @close="confirmingClear = false">
      <template #header>Clear selection</template>
      <template #body>Are you sure?</template>
      <template #footer>
        <TertiaryButton @click="confirmingClear = false">Cancel</TertiaryButton>
        <DangerButton @click="clear">Clear</DangerButton>
      </template>
    </ConfirmationModal>
  </div>
</template>
