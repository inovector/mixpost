<script setup>
import PageEmptyState from '@/Components/DataDisplay/PageEmptyState.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import ShareIcon from '@/Icons/Share.vue'
import PlusMini from '@/Icons/PlusMini.vue'

const emit = defineEmits(['connect'])
</script>
<template>
  <PageEmptyState
    title="No accounts connected yet"
    description="Connect the social accounts you publish to. Each one is ready for posts, the calendar and analytics as soon as it's connected."
  >
    <template #icon>
      <ShareIcon />
    </template>

    <PrimaryButton class="mt-base" @click="emit('connect')">
      <template #icon>
        <PlusMini />
      </template>
      Connect account
    </PrimaryButton>

    <template #preview>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-s">
        <div
          v-for="card in 8"
          :key="card"
          class="p-base flex flex-col items-center bg-surface border border-border rounded-default"
        >
          <div class="relative">
            <div class="size-12 rounded-square bg-container-neutral-stronger" />
            <div
              class="absolute -bottom-1.5 -inset-e-2 size-5 rounded-square bg-primary-100 ring-2 ring-surface"
            />
          </div>

          <div class="mt-s h-2.5 w-2/3 rounded-default bg-container-neutral-stronger" />
          <div class="mt-xs h-2 w-1/2 rounded-default bg-container-neutral-strong" />
        </div>
      </div>
    </template>
  </PageEmptyState>
</template>
