<script>
const sizes = {
  xs: 'w-5 h-5',
  sm: 'w-7 h-7',
  md: 'w-9 h-9',
  lg: 'w-16 h-16'
}

const fontSizes = {
  xs: 'text-[0.625rem]',
  sm: 'text-xs',
  md: 'text-sm',
  lg: 'text-2xl'
}

const identityCacheLimit = 500
const identityCache = new Map()

const initialsOf = name => {
  let initials = ''

  for (const part of name.trim().split(/[\s._-]+/)) {
    const character = part.match(/[\p{L}\p{N}]/u)

    if (character) {
      initials += character[0]
    }

    if (initials.length === 2) {
      break
    }
  }

  return initials.toUpperCase() || '?'
}

const hueOf = name => {
  let hash = 0

  for (let index = 0; index < name.length; index++) {
    hash = (name.charCodeAt(index) + ((hash << 5) - hash)) | 0
  }

  return Math.abs(hash) % 360
}

// Initials and the generated color depend only on the name, so the same people
// rendered over and over across lists, feeds and menus derive them once.
const identityOf = name => {
  const cached = identityCache.get(name)

  if (cached) {
    return cached
  }

  const hue = hueOf(name)

  const identity = {
    initials: initialsOf(name),
    style: {
      background: `hsl(${hue} 62% 88%)`,
      color: `hsl(${hue} 48% 28%)`
    }
  }

  if (identityCache.size >= identityCacheLimit) {
    identityCache.clear()
  }

  identityCache.set(name, identity)

  return identity
}
</script>
<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  name: {
    type: String,
    required: true
  },
  src: {
    type: String,
    default: ''
  },
  size: {
    type: String,
    default: 'md'
  },
  fill: {
    type: Boolean,
    default: false
  },
  square: {
    type: Boolean,
    default: false
  }
})

const sizeClasses = computed(() => {
  const fontSize = fontSizes[props.size] || fontSizes.md

  if (props.fill) {
    return `size-full ${fontSize}`
  }

  return `${sizes[props.size] || sizes.md} ${fontSize}`
})

// Remembers the address that failed rather than a flag, so a new address gets its own chance
// without a watcher on every avatar in a long list.
const failedSrc = ref('')

const showImage = computed(() => props.src && props.src !== failedSrc.value)

const identity = computed(() => identityOf(props.name || '?'))

// A square avatar (a workspace, a social account) follows the theme radius only up to a quarter of its
// size: past half the corners meet, and a round theme would turn it into a circle that reads as a person.
const radiusClass = computed(() => (props.square ? 'rounded-square' : 'rounded-full'))
</script>
<template>
  <!-- The ring sits on a pseudo-element so it stays visible over a photo, which would cover an
       inset ring painted on the avatar itself. -->
  <span
    role="img"
    :aria-label="name"
    :class="[sizeClasses, radiusClass]"
    :style="showImage ? null : identity.style"
    class="relative flex shrink-0 items-center justify-center overflow-hidden font-medium leading-none tracking-normal select-none after:absolute after:inset-0 after:rounded-[inherit] after:inset-ring-1 after:inset-ring-border-light-neutral after:pointer-events-none"
  >
    <img
      v-if="showImage"
      :src="src"
      alt=""
      loading="lazy"
      decoding="async"
      draggable="false"
      class="size-full object-cover"
      @error="failedSrc = src"
    />

    <template v-else>{{ identity.initials }}</template>

    <slot />
  </span>
</template>
