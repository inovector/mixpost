import { readonly, ref } from 'vue'

const STORAGE_KEY = 'mixpost-appearance'

const root = document.documentElement

// resources/views/partial/appearance.blade.php sets both attributes before the first paint and
// keeps `data-appearance` following the system while the preference is `system`.
const appearance = ref(root.getAttribute('data-appearance') || 'light')

new MutationObserver(() => {
  appearance.value = root.getAttribute('data-appearance') || 'light'
}).observe(root, { attributes: true, attributeFilter: ['data-appearance'] })

const systemPrefersDark = () => window.matchMedia('(prefers-color-scheme: dark)').matches

const setPreference = preference => {
  root.setAttribute('data-appearance-preference', preference)

  const resolved = preference === 'system' ? (systemPrefersDark() ? 'dark' : 'light') : preference

  root.setAttribute('data-appearance', resolved)

  try {
    localStorage.setItem(STORAGE_KEY, preference)
  } catch {
    // Storage can be unavailable (private mode); the attribute still applies to this page.
  }
}

const useAppearance = () => {
  return {
    appearance: readonly(appearance),
    setPreference
  }
}

export default useAppearance
