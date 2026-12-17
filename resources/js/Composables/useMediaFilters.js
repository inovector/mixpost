import { computed, reactive, watch } from 'vue'
import ls from '@/Services/ls'

export const MEDIA_TYPES = ['image', 'gif', 'video']

export const MEDIA_SORTS = ['newest', 'oldest', 'name', 'size']

// A search term is deliberately left out: coming back to a library silently narrowed to one word
// reads as an empty library, while a remembered sort or type is visible in the bar that set it.
// Built fresh each time so two libraries on one page never share the same `types` array.
const defaults = () => ({
  types: [],
  sort: 'newest'
})

const useMediaFilters = storageKey => {
  const readStored = () => {
    try {
      const stored = JSON.parse(ls.get(storageKey))

      if (!stored || typeof stored !== 'object') {
        return {}
      }

      return {
        types: Array.isArray(stored.types)
          ? stored.types.filter(type => MEDIA_TYPES.includes(type))
          : [],
        sort: MEDIA_SORTS.includes(stored.sort) ? stored.sort : 'newest'
      }
    } catch {
      return {}
    }
  }

  const filters = reactive({ ...defaults(), ...readStored() })

  watch(filters, value => {
    ls.set(storageKey, JSON.stringify({ types: value.types, sort: value.sort }))
  })

  // An unset filter is left out entirely rather than sent empty, so the request says what it means.
  const params = computed(() => {
    const value = { sort: filters.sort }

    if (filters.types.length) {
      value.type = filters.types
    }

    return value
  })

  return {
    filters,
    params
  }
}

export default useMediaFilters
