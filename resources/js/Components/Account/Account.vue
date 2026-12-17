<script setup>
import { computed } from 'vue'
import { providerAppearance } from '@/Constants/ProviderAppearance'
import ProviderIcon from '@/Components/Account/ProviderIcon.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import ExclamationCircleIcon from '@/Icons/ExclamationCircle.vue'
import Avatar from '../DataDisplay/Avatar.vue'

const props = defineProps({
  imgUrl: {
    type: [String, null],
    required: true
  },
  provider: {
    type: String,
    required: true
  },
  name: {
    type: String,
    required: true
  },
  active: {
    type: Boolean,
    default: false
  },
  size: {
    type: String,
    default: 'sm'
  },
  warningMessage: {
    type: String,
    default: ''
  }
})

const badgeClasses = computed(() => {
  const { badge, ring } = providerAppearance(props.provider)

  return [badge, ring || 'inset-ring-white/60']
})

// One row per size. The component's box is the avatar itself, and the badge rides its corner
// without taking any layout space: its centre sits at the same point of the avatar at every size
// — 94% across and 83% down — so a bigger plate only grows around it. Its padding is the only knob
// for the glyph, which stretches to fill the plate; it keeps the glyph below the square inscribed
// in the round plate (~70% of its size), so square logos clear the circle.
const sizes = {
  sm: { avatar: 'size-9', badge: 'size-6 p-1.25 -bottom-1.5 -inset-e-2.5', warning: 'size-3' },
  lg: { avatar: 'size-18', badge: 'size-8 p-1.75 -bottom-1 -inset-e-3', warning: 'size-4' }
}

const sizeClasses = computed(() => sizes[props.size] || sizes.sm)

const warningClass =
  'flex items-center justify-center rounded-full bg-danger text-white inset-ring-1 inset-ring-white/60'
</script>
<template>
  <span :class="[sizeClasses.avatar, { grayscale: !active }]" class="relative inline-flex shrink-0">
    <!-- A photo covers an inset ring painted on the image itself, so the ring rides on top, the
         same way Avatar draws its own. -->
    <span
      v-if="imgUrl"
      class="size-full rounded-full after:absolute after:inset-0 after:rounded-full after:inset-ring-1 after:inset-ring-border-light-neutral after:pointer-events-none"
    >
      <img :src="imgUrl" class="size-full object-cover rounded-full" alt="" />
    </span>
    <Avatar v-else :name="name" :size="size" fill />

    <!-- Given something to say beyond its one-line message — and a way out — the mark opens it on
         click instead of only naming the problem on hover. -->
    <Dropdown
      v-if="warningMessage && $slots.warning"
      placement="bottom-start"
      width-classes="w-72"
      class="absolute top-0 inset-s-0 flex"
    >
      <template #trigger>
        <button
          type="button"
          :aria-label="warningMessage"
          :class="[sizeClasses.warning, warningClass]"
          class="cursor-pointer focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"
        >
          <ExclamationCircleIcon class="size-full" />
        </button>
      </template>

      <template #content>
        <div class="p-s">
          <slot name="warning" />
        </div>
      </template>
    </Dropdown>

    <span
      v-else-if="warningMessage"
      v-tooltip="warningMessage"
      :class="[sizeClasses.warning, warningClass]"
      class="absolute top-0 inset-s-0"
    >
      <ExclamationCircleIcon class="size-full" />
    </span>

    <span
      :class="[sizeClasses.badge, badgeClasses]"
      class="flex items-center justify-center absolute rounded-full text-white inset-ring-1 [&>svg]:size-full"
    >
      <ProviderIcon :provider="provider" inherit-color />
    </span>
  </span>
</template>
