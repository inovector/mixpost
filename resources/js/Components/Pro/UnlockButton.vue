<script setup>
import PrimaryButton from "../Button/PrimaryButton.vue";
import LockOpen from "../../Icons/LockOpen.vue";
</script>
<template>
  <PrimaryButton
    href="https://mixpost.app/pricing?utm_medium=software&utm_source=mixpost&utm_campaign=ad_upgrade"
    native
    target="_blank"
    class="w-full justify-center mt-base"
  >
    <template #icon>
      <LockOpen />
    </template>
    Unlock with Mixpost Pro
  </PrimaryButton>
</template>
