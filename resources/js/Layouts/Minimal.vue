<script setup>
import { Link } from '@inertiajs/vue3'
import Logo from '@/Components/DataDisplay/Logo.vue'
import Notifications from '@/Components/Util/Notifications.vue'
</script>
<template>
  <div
    class="flex flex-col h-screen min-h-full row-py row-px overflow-y-auto bg-container-neutral"
    scroll-region
  >
    <div class="w-full max-w-(--container-5xl) mx-auto">
      <div class="flex justify-center mb-12">
        <Link :href="route('mixpost.dashboard')" class="flex items-center">
          <Logo />
        </Link>
      </div>

      <slot />
    </div>

    <Notifications />
  </div>
</template>
