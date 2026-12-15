<script setup>
import { provide, reactive } from 'vue'
import DefaultLayout from '@/Layouts/Default.vue'
import Sidebar from '@/Components/Sidebar/Sidebar.vue'
import Navigation from '@/Components/Navigation/NavBar.vue'
import MobileTabBar from '@/Components/Navigation/MobileTabBar.vue'

// The dashboard's filter outlives a visit to another page, so it lives in the layout.
const context = reactive({
  dashboard_filter: {
    account_id: null,
    period: '30_days'
  }
})

provide('appContext', context)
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
