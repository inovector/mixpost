<script setup>
import { computed, ref } from 'vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import Checkbox from '@/Components/Form/Checkbox.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import VerticallyScrollableContent from '@/Components/Surface/VerticallyScrollableContent.vue'
import SearchInput from '@/Components/Util/SearchInput.vue'
import NoResult from '@/Components/Util/NoResult.vue'
import ExclamationCircleIcon from '@/Icons/ExclamationCircle.vue'

const props = defineProps({
  modelValue: {
    required: true,
    type: Array
  },
  accounts: {
    required: true,
    type: Array
  },
  accountGroups: {
    type: Array,
    default: () => []
  },
  isSelectable: {
    type: Function,
    default: () => true
  },
  unselectableReason: {
    type: Function,
    default: () => ''
  },
  scrollable: {
    type: Boolean,
    default: true
  },
  padded: {
    type: Boolean,
    default: true
  },
  maxHeight: {
    type: String,
    default: 'lg'
  },
  autofocus: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:modelValue'])

const keyword = ref('')

const needle = computed(() => keyword.value.trim().toLowerCase())

const groupIdsByAccount = computed(() => {
  const byAccount = new Map()

  for (const group of props.accountGroups) {
    for (const accountId of group.account_ids) {
      const groupIds = byAccount.get(accountId)

      if (groupIds) {
        groupIds.push(group.id)
        continue
      }

      byAccount.set(accountId, [group.id])
    }
  }

  return byAccount
})

// Typing a group name is the fastest way to reach the accounts inside it, so a group the search
// matches brings its whole membership along with it.
const matchedGroupIds = computed(() => {
  if (!needle.value) {
    return null
  }

  return new Set(
    props.accountGroups
      .filter(group => group.name.toLowerCase().includes(needle.value))
      .map(group => group.id)
  )
})

const matchesGroup = account => {
  if (!matchedGroupIds.value?.size) {
    return false
  }

  const groupIds = groupIdsByAccount.value.get(account.id)

  return Boolean(groupIds?.some(groupId => matchedGroupIds.value.has(groupId)))
}

// The platform is not a heading any more, so the search carries it: typing a platform name — or the
// provider key behind it, for the ones whose name has moved on, like X — narrows to its accounts.
const filteredAccounts = computed(() => {
  if (!needle.value) {
    return props.accounts
  }

  return props.accounts.filter(account => {
    if (matchesGroup(account)) {
      return true
    }

    return [account.name, account.username, account.provider_name, account.provider]
      .filter(value => value)
      .some(value => value.toLowerCase().includes(needle.value))
  })
})

// The groups the user built come first, and everything outside them follows as one plain list. An
// account belonging to several groups shows up under each of them; the checkbox is bound to its id,
// so the copies never disagree.
const sections = computed(() => {
  const byGroup = new Map(
    props.accountGroups.map(group => [
      group.id,
      { key: `group:${group.id}`, name: group.name, isGroup: true, accounts: [] }
    ])
  )

  const ungrouped = { key: 'ungrouped', name: '', isGroup: false, accounts: [] }

  for (const account of filteredAccounts.value) {
    const groupIds = groupIdsByAccount.value.get(account.id)

    if (groupIds) {
      groupIds.forEach(groupId => byGroup.get(groupId).accounts.push(account))
      continue
    }

    ungrouped.accounts.push(account)
  }

  return [
    ...[...byGroup.values()].filter(section => section.accounts.length),
    ...(ungrouped.accounts.length ? [ungrouped] : [])
  ]
})

const selectedIds = computed(() => new Set(props.modelValue))

const isSelected = account => selectedIds.value.has(account.id)

const isBlocked = account => !isSelected(account) && !props.isSelectable(account)

// A bulk action hands over everything in view. Providers that refuse simultaneous posting are
// trimmed by the parent, which owns that rule, so the list never has to guess which one to keep.
const select = accounts => {
  const added = accounts.filter(account => !isSelected(account)).map(account => account.id)

  emit('update:modelValue', [...props.modelValue, ...added])
}

const deselect = accounts => {
  const removed = new Set(accounts.map(account => account.id))

  emit(
    'update:modelValue',
    props.modelValue.filter(accountId => !removed.has(accountId))
  )
}

const toggle = account => {
  if (isSelected(account)) {
    deselect([account])
    return
  }

  select([account])
}

const selectableAccounts = accounts => {
  return accounts.filter(account => isSelected(account) || props.isSelectable(account))
}

const selectedCount = accounts => accounts.filter(account => isSelected(account)).length

const isFullySelected = accounts => {
  const selectable = selectableAccounts(accounts)

  return selectable.length > 0 && selectable.every(account => isSelected(account))
}

const isPartiallySelected = accounts => {
  const selected = selectedCount(accounts)

  return selected > 0 && !isFullySelected(accounts)
}

const toggleSection = section => {
  if (isFullySelected(section.accounts)) {
    deselect(section.accounts)
    return
  }

  select(section.accounts)
}

const selectedInViewCount = computed(() => selectedCount(filteredAccounts.value))

const canSelectAll = computed(() => !isFullySelected(filteredAccounts.value))

// The list carries the gutter a dropdown needs. Dropped into a container that already has one, it
// gives it up — and an account sitting under a group heading indents by the width of a checkbox and
// its gap, so its own checkbox clears the group's.
const paddingClasses = computed(() => {
  if (props.padded) {
    return { edges: 'p-s pb-0', section: 'px-s', groupRow: 'ps-10 pe-s', row: 'px-s' }
  }

  return { edges: '', section: '', groupRow: 'ps-7', row: '' }
})
</script>
<template>
  <div>
    <div :class="paddingClasses.edges">
      <SearchInput
        v-model="keyword"
        size="sm"
        :autofocus="autofocus"
        placeholder="Search accounts"
      />

      <div v-if="filteredAccounts.length" class="mt-xs flex items-center justify-between gap-xs">
        <PureButton
          size="xs"
          :disabled="!canSelectAll"
          class="pl-0 disabled:opacity-50 disabled:hover:text-fg-neutral-secondary"
          @click="select(filteredAccounts)"
        >
          {{ `Select all (${filteredAccounts.length})` }}
        </PureButton>

        <PureButton
          size="xs"
          :disabled="!selectedInViewCount"
          class="pl-0 disabled:opacity-50 disabled:hover:text-fg-neutral-secondary"
          @click="deselect(filteredAccounts)"
        >
          Deselect all
        </PureButton>
      </div>
    </div>

    <component
      :is="scrollable ? VerticallyScrollableContent : 'div'"
      v-bind="scrollable ? { maxHeight } : {}"
    >
      <template v-if="filteredAccounts.length">
        <template v-for="(section, index) in sections" :key="section.key">
          <label
            v-if="section.isGroup"
            class="flex items-center gap-xs pt-s pb-xxs cursor-pointer"
            :class="paddingClasses.section"
          >
            <Checkbox
              :checked="isFullySelected(section.accounts)"
              :indeterminate="isPartiallySelected(section.accounts)"
              @update:checked="toggleSection(section)"
            />

            <span class="min-w-0 truncate text-xs font-medium text-fg-neutral-secondary">
              {{ section.name }}
            </span>

            <span class="ms-auto shrink-0 text-xs text-fg-neutral-secondary tabular-nums">
              {{ selectedCount(section.accounts) }}/{{ section.accounts.length }}
            </span>
          </label>

          <!-- Once the groups run out the rest of the accounts take over, and the rule reads better
               with a line drawn where the handover happens. -->
          <div v-else-if="index > 0" class="my-xs border-t border-border-light-neutral" />

          <template v-for="account in section.accounts" :key="`${section.key}:${account.id}`">
            <label
              class="flex items-center gap-xs py-s hover:bg-container-neutral transition-colors ease-in-out duration-200"
              :class="[
                section.isGroup ? paddingClasses.groupRow : paddingClasses.row,
                isBlocked(account) ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'
              ]"
            >
              <Checkbox
                :checked="isSelected(account)"
                :disabled="isBlocked(account)"
                @update:checked="toggle(account)"
              />

              <AccountLabel :account="account" class="grow">
                <ExclamationCircleIcon
                  v-if="isBlocked(account)"
                  v-tooltip="unselectableReason(account)"
                  class="ml-auto shrink-0 w-4! h-4! text-fg-warning"
                />
              </AccountLabel>
            </label>
          </template>
        </template>
      </template>

      <NoResult v-else with-padding class="pb-0">No accounts found</NoResult>
    </component>
  </div>
</template>
