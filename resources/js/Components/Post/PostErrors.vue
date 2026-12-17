<script setup>
import { computed, ref } from 'vue'
import usePostValidator from '@/Composables/usePostValidator'
import PureButton from '@/Components/Button/PureButton.vue'
import ExclamationTriangle from '@/Icons/ExclamationTriangle.vue'

const { errors } = usePostValidator()

// Each group holds its messages keyed by what they are about.
const issues = computed(() =>
  Object.values(errors.value || {}).flatMap(group => Object.values(group))
)

const summary = computed(() =>
  issues.value.length === 1 ? '1 issue' : `${issues.value.length} issues`
)

const expanded = ref(false)
</script>
<template>
  <div
    v-if="issues.length"
    class="relative z-10 shadow-card px-m py-xs text-xs font-medium bg-container-error text-fg-error"
  >
    <div class="flex items-center gap-xs min-w-0">
      <ExclamationTriangle class="size-5! shrink-0" />

      <span class="shrink-0 font-semibold">{{ summary }}</span>

      <span v-if="!expanded" class="truncate">· {{ issues[0] }}</span>

      <PureButton
        v-if="expanded || issues.length > 1"
        link-style
        size="xs"
        class="ms-auto shrink-0 px-0! min-h-0! py-0!"
        @click="expanded = !expanded"
      >
        {{ expanded ? 'Show less' : 'Show all issues' }}
      </PureButton>
    </div>

    <ul v-if="expanded" class="mt-xs flex flex-col gap-xxs ps-7">
      <li v-for="(issue, index) in issues" :key="index" class="flex items-baseline gap-xs">
        <span class="shrink-0 size-1.5 rounded-full -translate-y-px bg-fg-error" />
        <span>{{ issue }}</span>
      </li>
    </ul>
  </div>
</template>
