<script setup>
import Avatar from '@/Components/DataDisplay/Avatar.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'
import DuplicateMiniIcon from '@/Icons/DuplicateMini.vue'
</script>
<template>
  <div class="flex items-start gap-xs">
    <Avatar name="Northwind Café" size="sm" />

    <div class="min-w-0 flex-1">
      <p class="text-sm line-clamp-2">Our new autumn menu is here, with two brand new pastries.</p>

      <div class="mt-xxs flex flex-wrap items-center gap-xs">
        <Badge variant="success" size="sm">8.2% engagement</Badge>
        <span class="inline-flex items-center gap-xxs text-xs text-primary-500">
          <DuplicateMiniIcon class="size-3.5!" />
          Post it again
        </span>
      </div>
    </div>
  </div>
</template>
