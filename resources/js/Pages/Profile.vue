<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Panel from '@/Components/Surface/Panel.vue'
import UserAccount from '@/Components/Profile/UserAccount.vue'
import Preferences from '@/Components/Profile/Preferences.vue'
import Password from '@/Components/Profile/Password.vue'
import TwoFactorAuth from '@/Components/Profile/TwoFactorAuth.vue'

const props = defineProps({
  settings: {
    type: Object,
    required: true
  },
  timezoneList: {
    type: Object,
    required: true
  },
  isTwoFactorAuthEnabled: {
    type: Boolean,
    default: false
  }
})

const form = useForm(props.settings)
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
        <template #title>My Preferences</template>
        <template #description>Update your general preferences.</template>

        <Preferences :form="form" :timezone-list="timezoneList" />
      </Panel>

      <Panel>
        <template #title>Update Password</template>
        <template #description>
          Ensure your account is using a long, random password to stay secure.
        </template>

        <Password />
      </Panel>

      <Panel v-if="isTwoFactorAuthEnabled">
        <template #title>Two Factor Authentication</template>
        <template #description>
          Add a second step to signing in, so a stolen password is not enough to get into your account.
        </template>

        <TwoFactorAuth />
      </Panel>
    </div>
  </div>
</template>
