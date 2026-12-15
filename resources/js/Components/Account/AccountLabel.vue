<script setup>
import Account from '@/Components/Account/Account.vue'

defineProps({
  account: {
    required: true,
    type: Object
  },
  size: {
    type: String,
    default: 'sm'
  },
  active: {
    type: Boolean,
    default: true
  }
})
</script>
<template>
  <span class="flex min-w-0 items-center gap-m">
    <Account
      :provider="account.provider"
      :name="account.name"
      :img-url="account.image"
      :active="active"
      :size="size"
      :warning-message="account.authorized === false ? 'Unauthorized' : ''"
      class="shrink-0"
    >
      <template v-if="$slots.warning" #warning>
        <slot name="warning" />
      </template>
    </Account>

    <span class="min-w-0 truncate text-sm">{{ account.name }}</span>

    <slot />
  </span>
</template>
