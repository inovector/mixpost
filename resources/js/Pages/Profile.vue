<script setup>
import { Head } from '@inertiajs/vue3'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Panel from '@/Components/Surface/Panel.vue'
import UserAccount from '@/Components/Profile/UserAccount.vue'
import Password from '@/Components/Profile/Password.vue'
</script>
<template>
  <Head title="My Settings" />

  <PageHeader title="My Settings" />

  <div class="w-full mx-auto row-px row-py">
    <div class="w-full flex flex-col gap-base">
      <Panel>
        <template #title>Profile Information</template>
        <template #description>Update your account's profile information and email address.</template>

        <UserAccount />
      </Panel>

      <Panel>
        <template #title>Update Password</template>
        <template #description>
          Ensure your account is using a long, random password to stay secure.
        </template>

        <Password />
      </Panel>
    </div>
  </div>
</template>
