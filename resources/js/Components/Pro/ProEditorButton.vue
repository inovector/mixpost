<script setup>
import GhostButton from "../Button/GhostButton.vue";
import ProLabel from "./ProLabel.vue";
import UpgradePro from "./UpgradePro.vue";

defineProps({
    tooltip: {
        type: String,
        required: true
    },
    placement: {
        type: String,
        default: 'unknown'
    },
    showLabelHover: {
        type: Boolean,
        default: true
    }
});
</script>
<template>
  <div class="relative group">
    <UpgradePro :placement="placement">
      <template #trigger>
        <GhostButton v-tooltip="tooltip" size="xs" class="text-fg-neutral-tertiary!">
          <template #icon>
            <slot />
          </template>
        </GhostButton>
      </template>
    </UpgradePro>

    <div
      :class="{
        'opacity-0 group-hover:opacity-100 transition-opacity ease-in-out duration-200':
          showLabelHover
      }"
      class="pointer-events-none absolute top-0 right-0 -mt-xxs -mr-xxs"
    >
      <ProLabel :with-title="false" padding-class="p-[1px]" />
    </div>
  </div>
</template>
