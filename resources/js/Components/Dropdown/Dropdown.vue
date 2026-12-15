<script setup>
import { nextTick, ref } from 'vue'
import { Dropdown as VDropdown } from 'floating-vue'
import '@css/overrideVDropdown.css'

const props = defineProps({
  placement: {
    type: String,
    default: 'bottom'
  },
  widthClasses: {
    type: String,
    default: 'w-48'
  },
  headerPadding: {
    type: String,
    default: 'p-s'
  },
  contentClasses: {
    type: Array,
    default: () => ['py-0']
  },
  closeableOnContent: {
    type: Boolean,
    default: true
  },
  autofocus: {
    type: Boolean,
    default: false
  },
  // Set where the content holds a control with a popper or a modal of its own — a time field's
  // list, a colour picker, a confirmation. Those render into their own portal, so a click inside one
  // lands outside this popper's node and would otherwise read as a click away from the menu.
  nestedPoppers: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['open', 'close'])

const header = ref(null)
const content = ref(null)

// The popper is mounted while still hidden, so the browser drops the `autofocus` of anything inside
// it. floating-vue spends two frames revealing it and reaches for the focus itself on the way out —
// waiting a tick before those frames puts our own claim last, so nothing takes it straight back.
const focusContent = async () => {
  if (!props.autofocus) {
    return
  }

  await nextTick()

  requestAnimationFrame(() =>
    requestAnimationFrame(() => {
      const field =
        header.value?.querySelector('[autofocus]') || content.value?.querySelector('[autofocus]')

      field?.focus()
    })
  )
}

// Returning false leaves the menu open. The nested popper decides for itself what a click inside
// it means; this one must not disappear from under it.
const shouldAutoHide = event => {
  if (!props.nestedPoppers) {
    return true
  }

  return !event.target?.closest?.('.v-popper__popper, .modal-visible')
}

const closeOnContentClick = hide => {
  if (props.closeableOnContent) {
    close(hide)
  }
}

const close = hide => {
  if (hide !== undefined) {
    hide()
  }

  emit('close')
}
</script>
<template>
  <VDropdown
    :placement="placement"
    :auto-hide="shouldAutoHide"
    :no-auto-focus="autofocus"
    @show="emit('open')"
    @apply-show="focusContent"
    @apply-hide="close"
  >
    <template #default="{ shown }">
      <slot name="trigger" :shown="shown" />
    </template>

    <template #popper="{ hide }">
      <div
        v-if="$slots.header"
        ref="header"
        :class="[headerPadding]"
        class="border-b border-border"
      >
        <slot name="header" />
      </div>
      <div ref="content" :class="[contentClasses, widthClasses]" @click="closeOnContentClick(hide)">
        <slot name="content" :close="() => close(hide)" />
      </div>
    </template>
  </VDropdown>
</template>
