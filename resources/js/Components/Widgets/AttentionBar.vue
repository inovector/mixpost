<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import Alert from '@/Components/Util/Alert.vue'
import ChevronRightIcon from '@/Icons/ChevronRight.vue'

const props = defineProps({
  attention: {
    type: Object,
    required: true
  }
})

// Only real trouble earns a row here. A widget that reports "0 problems" is noise the reader
// learns to skip, and takes the genuine warnings with it.
const items = computed(() => {
  const list = []
  const failed = props.attention.failed_posts
  const accounts = props.attention.unauthorized_accounts

  if (failed) {
    list.push({
      key: 'failed',
      message: failed === 1 ? '1 post failed to publish' : `${failed} posts failed to publish`,
      href: route('mixpost.posts.index', { status: 'failed' })
    })
  }

  if (accounts.length) {
    list.push({
      key: 'accounts',
      message:
        accounts.length === 1
          ? `${accounts[0].name} is disconnected`
          : `${accounts.length} accounts are disconnected`,
      href: route('mixpost.accounts.index')
    })
  }

  return list
})
</script>
<template>
  <Alert v-if="items.length" variant="warning" :closeable="false">
    <div class="flex flex-wrap items-center gap-x-base gap-y-xs">
      <Link
        v-for="item in items"
        :key="item.key"
        :href="item.href"
        class="inline-flex items-center gap-xxs hover:link-underline"
      >
        <span>{{ item.message }}</span>
        <ChevronRightIcon class="shrink-0 size-4!" />
      </Link>
    </div>
  </Alert>
</template>
