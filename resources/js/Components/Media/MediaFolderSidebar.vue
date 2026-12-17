<script setup>
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import MediaProFeatures from '@/Components/Media/MediaProFeatures.vue'
import HomeIcon from '@/Icons/Home.vue'
</script>
<template>
  <div class="w-full flex flex-col gap-l">
    <MenuGroupBody>
      <MenuItem :active="true">
        <template #icon>
          <HomeIcon class="!w-4 !h-4" />
        </template>
        Home
      </MenuItem>
    </MenuGroupBody>

    <MediaProFeatures />
  </div>
</template>
