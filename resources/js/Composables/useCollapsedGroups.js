import { computed, ref } from 'vue'
import ls from '@/Services/ls'

// Remembers which groups the user folded away. Only the collapsed ones are stored, so a fresh
// browser — or an entry naming groups that no longer exist — lands on everything open.
const useCollapsedGroups = (storageKey, groups) => {
  const readCollapsed = () => {
    try {
      const stored = JSON.parse(ls.get(storageKey))

      return Array.isArray(stored) ? stored.filter(group => groups.includes(group)) : []
    } catch {
      return []
    }
  }

  const collapsedGroups = ref(readCollapsed())

  const allCollapsed = computed(() => collapsedGroups.value.length === groups.length)

  const storeCollapsed = value => {
    collapsedGroups.value = value
    ls.set(storageKey, JSON.stringify(value))
  }

  const isOpen = group => !collapsedGroups.value.includes(group)

  const setOpen = (group, open) => {
    storeCollapsed(
      open
        ? collapsedGroups.value.filter(item => item !== group)
        : [...collapsedGroups.value, group]
    )
  }

  const toggleAll = () => {
    storeCollapsed(allCollapsed.value ? [] : [...groups])
  }

  return {
    collapsedGroups,
    allCollapsed,
    isOpen,
    setOpen,
    toggleAll
  }
}

export default useCollapsedGroups
