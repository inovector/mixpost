<script setup>
import { ref, onMounted, onUnmounted, computed, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import emitter from '@/Services/emitter'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import CheckIcon from '@/Icons/Check.vue'
import ExclamationIcon from '@/Icons/Exclamation.vue'
import XIcon from '@/Icons/XMarkMini.vue'

const AUTO_CLOSE_DELAY = 5000

// A burst of notifications stacks up instead of overwriting itself, but only so far — past this the
// oldest ones leave, since a screen full of toasts hides the page they are about.
const MAX_TOASTS = 4

const VARIANT_ICONS = {
  success: CheckIcon,
  warning: ExclamationIcon,
  error: ExclamationIcon,
  info: ExclamationIcon
}

const VARIANT_COLOR_CLASSES = {
  info: 'bg-container-info text-fg-info',
  success: 'bg-container-success text-fg-success',
  warning: 'bg-container-warning text-fg-warning',
  error: 'bg-container-error text-fg-error'
}

const toasts = ref([])

// Timers stay out of the reactive array: they change on every hover and nothing renders them.
const timers = new Map()
let lastId = 0

const clearTimer = id => {
  const timer = timers.get(id)

  if (!timer) {
    return
  }

  clearTimeout(timer.handle)
  timers.delete(id)
}

const close = id => {
  clearTimer(id)
  toasts.value = toasts.value.filter(toast => toast.id !== id)
}

const startTimer = (id, delay) => {
  clearTimer(id)

  timers.set(id, {
    handle: setTimeout(() => close(id), delay),
    remaining: delay,
    startedAt: Date.now()
  })
}

const closeGroup = group => {
  toasts.value.filter(toast => toast.group === group).forEach(toast => close(toast.id))
}

const dismissGroup = ({ group }) => closeGroup(group)

const open = (variant, message, button, group = null) => {
  const id = ++lastId

  if (group) {
    closeGroup(group)
  }

  toasts.value.push({
    id,
    variant,
    message: message.replace(/\n/g, '<br />'),
    button: button || null,
    group
  })

  while (toasts.value.length > MAX_TOASTS) {
    close(toasts.value[0].id)
  }

  startTimer(id, AUTO_CLOSE_DELAY)
}

const runAction = toast => {
  close(toast.id)
  toast.button.action()
}

const pauseTimer = id => {
  const timer = timers.get(id)

  if (!timer || !timer.handle) {
    return
  }

  clearTimeout(timer.handle)
  timer.handle = null
  timer.remaining -= Date.now() - timer.startedAt
}

const resumeTimer = id => {
  const timer = timers.get(id)

  if (!timer || timer.handle) {
    return
  }

  startTimer(id, timer.remaining > 0 ? timer.remaining : AUTO_CLOSE_DELAY)
}

onMounted(() => {
  emitter.on('notify', e => open(e.variant, e.message, e.button, e.group))
  emitter.on('dismissNotifications', dismissGroup)
})

onUnmounted(() => {
  emitter.off('notify')
  emitter.off('dismissNotifications', dismissGroup)
  timers.forEach(timer => clearTimeout(timer.handle))
  timers.clear()
})

// Flash Messages
const flash = computed(() => {
  return usePage().props.flash
})

watch(
  () => flash.value,
  () => {
    if (flash.value.success) {
      open('success', flash.value.success)
    }

    if (flash.value.warning) {
      open('warning', flash.value.warning)
    }

    if (flash.value.error) {
      open('error', flash.value.error)
    }

    if (flash.value.info) {
      open('info', flash.value.info)
    }
  },
  {
    immediate: true,
    deep: true
  }
)
</script>
<template>
  <teleport to="body">
    <TransitionGroup
      tag="div"
      class="fixed bottom-0 left-0 right-0 ml-s mr-s mb-xl md:left-auto md:ml-0 md:mr-xl md:w-80 flex flex-col gap-xs z-50"
      aria-live="polite"
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 translate-y-2"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition ease-in duration-200"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-2"
      move-class="transition-transform ease-out duration-200"
    >
      <div
        v-for="toast in toasts"
        :key="toast.id"
        class="flex items-center p-s rounded-default bg-container-overlay backdrop-blur-overlay border border-border-light-neutral shadow-overlay"
        @mouseenter="pauseTimer(toast.id)"
        @mouseleave="resumeTimer(toast.id)"
      >
        <div
          :class="VARIANT_COLOR_CLASSES[toast.variant]"
          class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center mr-s rtl:mr-0 rtl:ml-s"
        >
          <component :is="VARIANT_ICONS[toast.variant]" />
        </div>
        <div class="grow min-w-0">
          <div class="text-sm wrap-break-word" v-html="toast.message" />
          <div v-if="toast.button" class="mt-xs">
            <TertiaryButton v-if="toast.button.action" @click="runAction(toast)">
              {{ toast.button.name }}
            </TertiaryButton>
            <Link v-else :href="toast.button.href">
              <TertiaryButton @click="close(toast.id)">{{ toast.button.name }}</TertiaryButton>
            </Link>
          </div>
        </div>
        <button
          aria-label="Dismiss"
          class="shrink-0 ml-s rtl:ml-0 rtl:mr-s text-fg-neutral-secondary hover:text-fg-neutral-primary hover:rotate-90 transition ease-in-out duration-300"
          @click="close(toast.id)"
        >
          <XIcon />
        </button>
      </div>
    </TransitionGroup>
  </teleport>
</template>
