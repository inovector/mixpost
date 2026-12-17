// Label colours. Each is deep enough to read at 3:1 against the page on the light appearance
// (WCAG 1.4.11 for a mark that carries meaning), so a pale yellow or lime dot does not vanish.
export const COLOR_PALLET = {
  'slate-500': '#64748b',
  'stone-500': '#78716c',
  'gray-900': '#111827',
  'red-500': '#ef4444',
  'red-700': '#b91c1c',
  'orange-600': '#ea580c',
  'orange-700': '#c2410c',
  'amber-700': '#b45309',
  'yellow-700': '#a16207',
  'lime-700': '#4d7c0f',
  'green-700': '#15803d',
  'emerald-600': '#059669',
  'teal-600': '#0d9488',
  'cyan-600': '#0891b2',
  'cyan-800': '#155e75',
  'sky-600': '#0284c7',
  'sky-700': '#0369a1',
  'blue-500': '#3b82f6',
  'indigo-500': '#6366f1',
  'violet-500': '#8b5cf6',
  'purple-500': '#a855f7',
  'fuchsia-500': '#d946ef',
  'pink-500': '#ec4899',
  'rose-500': '#f43f5e'
}

export const colorDark = '#0f172a'
export const colorLight = '#f8fafc'

export const COLOR_PALLET_LIST = () => {
  const array = []

  for (const color in COLOR_PALLET) {
    array.push(COLOR_PALLET[color])
  }

  return array
}
