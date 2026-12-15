<script setup>
import { computed } from 'vue'
import AccountLabel from '@/Components/Account/AccountLabel.vue'
import PostStatus from '@/Components/Post/PostStatus.vue'
import PureButtonLink from '@/Components/Button/PureButtonLink.vue'
import Alert from '@/Components/Util/Alert.vue'
import ArrowTopRightOnSquare from '@/Icons/ArrowTopRightOnSquareMini.vue'

const props = defineProps({
  item: {
    type: Object,
    required: true
  }
})

// The server stores whatever the platform answered: a list of messages, or an object of them.
const errorMessages = errors => {
  if (!errors) {
    return []
  }

  const list = Array.isArray(errors) ? errors : Object.values(errors)

  return list.map(error => (typeof error === 'string' ? error : JSON.stringify(error)))
}

// Lite keeps no publish state per account, so it is read from what each account ended up with:
// a post on the platform, an error, or neither yet.
const accountStatus = (account, errors) => {
  if (account.external_url) {
    return 'PUBLISHED'
  }

  if (errors.length) {
    return 'FAILED'
  }

  if (props.item.status === 'PUBLISHING') {
    return 'PUBLISHING'
  }

  return null
}

const deliveries = computed(() => {
  return props.item.accounts.map(account => {
    const errors = errorMessages(account.errors)
    const status = accountStatus(account, errors)

    return {
      account,
      status,
      // Until an account has gone out the row says when it leaves.
      departure: status === null ? props.item.scheduled_at?.human : null,
      errors
    }
  })
})
</script>
<template>
  <ul class="divide-y divide-border">
    <li v-for="delivery in deliveries" :key="delivery.account.id" class="py-m first:pt-0 last:pb-0">
      <div class="flex items-center gap-m">
        <AccountLabel :account="delivery.account" class="grow font-medium" />

        <div class="flex shrink-0 items-center gap-s">
          <span v-if="delivery.departure" class="text-sm text-fg-neutral-secondary">
            {{ delivery.departure }}
          </span>

          <PostStatus v-if="delivery.status" :value="delivery.status" />

          <PureButtonLink
            v-if="delivery.account.external_url"
            v-tooltip="'View on platform'"
            :native="true"
            :href="delivery.account.external_url"
            target="_blank"
          >
            <template #icon>
              <ArrowTopRightOnSquare class="size-5!" />
            </template>
          </PureButtonLink>
        </div>
      </div>

      <Alert v-if="delivery.errors.length" variant="error" :closeable="false" class="mt-m">
        <div
          v-for="(error, index) in delivery.errors"
          :key="index"
          class="wrap-break-word hyphens-none"
        >
          {{ error }}
        </div>
      </Alert>
    </li>
  </ul>
</template>
