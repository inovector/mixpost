<script setup>
import DefaultLayout from '@/Layouts/Default.vue'
import Sidebar from '@/Components/Sidebar/Sidebar.vue'
import Navigation from '@/Components/Navigation/NavBar.vue'
import MobileTabBar from '@/Components/Navigation/MobileTabBar.vue'
</script>
<template>
  <DefaultLayout>
    <template #sidebar>
      <Sidebar />
    </template>

    <template #navigation>
      <Navigation />
    </template>

    <template #bottomNavigation>
      <MobileTabBar />
    </template>

    <slot />
  </DefaultLayout>
</template>
