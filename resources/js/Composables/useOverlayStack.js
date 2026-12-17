import { onUnmounted, watch } from 'vue'

// Overlays open on top of each other (a preview over a dialog over a panel), so Escape reaches
// only the topmost one and the page stays scroll-locked until the last one closes.
const stack = []

const onKeydown = event => {
  if (event.key !== 'Escape') {
    return
  }

  stack[stack.length - 1].onEscape()
}

const useOverlayStack = (isOpen, onEscape) => {
  const entry = { onEscape }

  const push = () => {
    if (!stack.length) {
      document.addEventListener('keydown', onKeydown)
      document.body.style.overflow = 'hidden'
    }

    stack.push(entry)
  }

  const remove = () => {
    const index = stack.indexOf(entry)

    if (index === -1) {
      return
    }

    stack.splice(index, 1)

    if (stack.length) {
      return
    }

    document.removeEventListener('keydown', onKeydown)
    document.body.style.overflow = null
  }

  watch(isOpen, value => (value ? push() : remove()), { immediate: true })

  onUnmounted(remove)
}

export default useOverlayStack
