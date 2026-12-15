import { vTooltip } from 'floating-vue'

// floating-vue's tooltip, plus the accessible name it never gives: an icon-only button with only a
// tooltip is announced as just "button". Its tooltip text becomes its `aria-label` — only on a
// control, only when it shows no text of its own (an aria-label would replace that text), and
// never over a label the author wrote.
const INTERACTIVE =
  'button, a[href], [role="button"], [role="link"], [role="menuitem"], [role="tab"]'

const tooltipText = value => {
  const text = typeof value === 'string' ? value : value?.content

  return typeof text === 'string' ? text.trim() : ''
}

const syncLabel = (el, value) => {
  const ownsLabel = el.dataset.tooltipLabel !== undefined

  if (!ownsLabel && el.hasAttribute('aria-label')) {
    return
  }

  const text = tooltipText(value)

  if (!text || !el.matches(INTERACTIVE) || el.textContent.trim()) {
    if (ownsLabel) {
      el.removeAttribute('aria-label')
      delete el.dataset.tooltipLabel
    }

    return
  }

  el.setAttribute('aria-label', text)
  el.dataset.tooltipLabel = ''
}

export default {
  beforeMount(...args) {
    vTooltip.beforeMount(...args)
  },
  mounted(el, binding) {
    syncLabel(el, binding.value)
  },
  updated(el, binding, ...rest) {
    vTooltip.updated(el, binding, ...rest)
    syncLabel(el, binding.value)
  },
  beforeUnmount(...args) {
    vTooltip.beforeUnmount(...args)
  }
}
