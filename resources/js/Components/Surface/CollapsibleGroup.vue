<script setup>
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import ChevronDownMini from '@/Icons/ChevronDownMini.vue'

defineProps({
  title: {
    type: String,
    required: true
  },
  open: {
    type: Boolean,
    default: true
  },
  headerClasses: {
    type: String,
    default: 'px-s py-s'
  }
})

const emit = defineEmits(['update:open'])
</script>
<template>
  <div>
    <button
      type="button"
      class="group flex w-full cursor-pointer items-center justify-between gap-s"
      :class="headerClasses"
      @click="emit('update:open', !open)"
    >
      <MenuGroupHeader class="transition-colors group-hover:text-fg-neutral-primary">
        {{ title }}
      </MenuGroupHeader>

      <ChevronDownMini
        class="w-4! h-4! shrink-0 text-fg-neutral-secondary transition-transform duration-200"
        :class="{ '-rotate-90 rtl:rotate-90': !open }"
      />
    </button>

    <div v-if="open">
      <slot />
    </div>
  </div>
</template>
