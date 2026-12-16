<script setup>
import { computed, ref } from 'vue'
import UpgradePro from '../Pro/UpgradePro.vue'
import PureButton from '../Button/PureButton.vue'
import ProStar from '../../Icons/ProStar.vue'
import XMarkIcon from '../../Icons/XMarkMini.vue'

// A Facebook video goes out as a feed post in Lite. This is the moment a Reel or a Story is the
// natural next question, so it is the one place the editor brings Pro up on its own.
const props = defineProps({
  selectedAccounts: {
    type: Array,
    required: true
  },
  media: {
    type: Array,
    required: true
  }
})

const STORAGE_KEY = 'mixpost_facebook_reel_hint_dismissed'

const isDismissed = ref(localStorage.getItem(STORAGE_KEY) === '1')

const dismiss = () => {
  localStorage.setItem(STORAGE_KEY, '1')
  isDismissed.value = true
}

const show = computed(
  () =>
    !isDismissed.value &&
    props.selectedAccounts.some(account => account.provider === 'facebook_page') &&
    props.media.some(item => item.is_video)
)
</script>
<template>
  <div v-if="show" class="flex items-center gap-xs text-sm text-fg-neutral-secondary">
    <ProStar class="size-4! shrink-0 text-primary-500" />

    <UpgradePro placement="editor_facebook_reel">
      <template #trigger>
        <button
          type="button"
          class="text-left hover:text-primary-500 focus-visible:outline-2 focus-visible:outline-primary-500 rounded-default transition-colors"
        >
          Publish this video as a Facebook Reel or Story with Pro
        </button>
      </template>
    </UpgradePro>

    <PureButton aria-label="Dismiss" class="ml-auto shrink-0" @click="dismiss">
      <XMarkIcon class="size-4!" />
    </PureButton>
  </div>
</template>
