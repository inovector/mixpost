<script setup>
import { computed, ref } from 'vue'
import { nanoid } from 'nanoid'
import PureButton from '../Button/PureButton.vue'
import Input from './Input.vue'
import Eye from '@/Icons/EyeMini.vue'
import EyeSlash from '@/Icons/EyeSlashMini.vue'
import ArrowPath from '@/Icons/ArrowPathMini.vue'

const props = defineProps({
  modelValue: {
    type: String,
    required: true
  },
  error: {
    type: Boolean,
    default: false
  },
  id: {
    type: String,
    default: ''
  },
  autocomplete: {
    type: String,
    default: 'off'
  },
  placeholder: {
    type: String,
    default: ''
  },
  required: {
    type: Boolean,
    default: false
  },
  revealText: {
    type: String,
    default: 'Reveal'
  },
  hideText: {
    type: String,
    default: 'Hide'
  },
  generatable: {
    type: Boolean,
    default: false
  },
  generateText: {
    type: String,
    default: 'Generate'
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:modelValue'])

const type = ref('password')

const isVisible = computed(() => {
  return type.value === 'text'
})

const text = computed(() => {
  return isVisible.value ? props.hideText : props.revealText
})

const toggleType = () => {
  type.value = type.value === 'text' ? 'password' : 'text'
}

const generateToken = () => {
  // Reveal so the freshly generated value can be copied.
  type.value = 'text'

  emit('update:modelValue', nanoid(32))
}
</script>
<template>
  <div class="flex relative items-center w-full">
    <Input
      :id="id"
      :type="type"
      :value="modelValue"
      :autocomplete="autocomplete"
      :placeholder="placeholder"
      :error="error"
      :disabled="disabled"
      :required="required"
      :class="generatable ? 'pr-[4.5rem]' : 'pr-xl'"
      @update:model-value="$emit('update:modelValue', $event)"
    />

    <div class="absolute right-0 flex items-center mr-xs">
      <PureButton v-if="generatable" v-tooltip="generateText" class="mr-xs" @click="generateToken">
        <template #icon>
          <ArrowPath />
        </template>
      </PureButton>

      <PureButton v-tooltip="text" @click="toggleType">
        <template #icon>
          <Eye v-if="!isVisible" />
          <EyeSlash v-else />
        </template>
      </PureButton>
    </div>
  </div>
</template>
