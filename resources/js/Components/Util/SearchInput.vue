<script setup>
import Input from '@/Components/Form/Input.vue'
import MagnifyingGlassIcon from '@/Icons/MagnifyingGlass.vue'
import XIcon from '@/Icons/X.vue'

defineProps({
  modelValue: {
    required: true,
    type: String
  },
  placeholder: {
    type: String,
    default: null
  },
  size: {
    type: String,
    default: 'md'
  },
  autofocus: {
    type: Boolean,
    default: false
  }
})

defineEmits(['update:modelValue'])
</script>
<template>
  <div class="relative">
    <Input
      id="keyword"
      type="text"
      :value="modelValue"
      :size="size"
      :placeholder="placeholder ?? 'Search by keyword'"
      :autofocus="autofocus"
      autocomplete="off"
      autocorrect="off"
      autocapitalize="off"
      spellcheck="false"
      class="w-full pl-11 pr-11"
      @update:model-value="$emit('update:modelValue', $event)"
    />

    <label for="keyword" class="absolute inset-y-0 left-0 ml-s flex items-center">
      <MagnifyingGlassIcon class="text-fg-neutral-secondary" />
    </label>

    <div
      v-if="modelValue"
      tabindex="0"
      role="button"
      class="absolute inset-y-0 right-0 mr-xs flex items-center"
      @click="$emit('update:modelValue', '')"
    >
      <XIcon
        class="w-5! h-5! text-fg-neutral-secondary hover:text-fg-neutral-primary transition-colors ease-in-out duration-200"
      />
    </div>
  </div>
</template>
