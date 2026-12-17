<script setup>
import { computed } from 'vue'
import PrimaryButton from '../Button/PrimaryButton.vue'
import ProStar from '../../Icons/ProStar.vue'
import { UPSELL_CAMPAIGN, UPSELL_SURFACE, upsellUrl } from '@/Constants/Upsell'

const props = defineProps({
  placement: {
    type: String,
    default: 'unknown'
  }
})

const href = computed(() =>
  upsellUrl(UPSELL_CAMPAIGN.UPGRADE_PRO, props.placement, UPSELL_SURFACE.MODAL)
)
</script>
<template>
  <PrimaryButton :href="href" native target="_blank" class="w-full justify-center mt-base">
    <template #icon>
      <ProStar />
    </template>
    Get Mixpost Pro
  </PrimaryButton>
</template>
