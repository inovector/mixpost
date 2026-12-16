import { ref } from 'vue'

// An offer the user can put away for a while, remembered per browser: one they can hide is one they do not learn to resent.
const useHiddenForDays = (storageKey, days) => {
  const read = () => {
    try {
      return Number(window.localStorage.getItem(storageKey)) > Date.now()
    } catch {
      return false
    }
  }

  const isHidden = ref(read())

  const hide = () => {
    try {
      window.localStorage.setItem(storageKey, String(Date.now() + days * 24 * 60 * 60 * 1000))
    } catch {
      // Without storage it simply comes back on the next visit.
    }

    isHidden.value = true
  }

  return { isHidden, hide }
}

export default useHiddenForDays
