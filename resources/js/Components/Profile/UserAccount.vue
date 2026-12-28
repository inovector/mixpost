<script setup>
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import useAuth from '../../Composables/useAuth'
import useNotifications from '@/Composables/useNotifications'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import Input from '../Form/Input.vue'
import InputHidden from '../Form/InputHidden.vue'
import Error from '../Form/Error.vue'
import Label from '../Form/Label.vue'

const { user } = useAuth()
const { notify } = useNotifications()

const form = useForm({
  name: user.value.name,
  email: user.value.email,
  current_password: ''
})

const emailChanged = computed(() => form.email !== user.value.email)

const save = () => {
  form.put(route('mixpost.profile.updateUser'), {
    preserveScroll: true,
    onSuccess() {
      form.reset('current_password')
      notify('success', 'The account has been updated')
    }
  })
}
</script>
<template>
  <form @submit.prevent="save">
    <Error v-for="(error, key) in form.errors" :key="key" :message="error" class="mb-xs" />

    <HorizontalGroup class="mt-base">
      <template #title>
        <Label for="name">Name</Label>
      </template>

      <Input id="name" v-model="form.name" type="text" :error="form.errors.name" />
    </HorizontalGroup>

    <HorizontalGroup class="mt-base">
      <template #title>
        <Label for="email">Email</Label>
      </template>

      <Input id="email" v-model="form.email" type="email" :error="form.errors.email" />
    </HorizontalGroup>

    <HorizontalGroup v-if="emailChanged" class="mt-base">
      <template #title>
        <Label for="email_current_password">Current password</Label>
      </template>

      <template #description>Needed to change your email.</template>

      <InputHidden
        id="email_current_password"
        v-model="form.current_password"
        :error="!!form.errors.current_password"
        autocomplete="current-password"
        required
      />
    </HorizontalGroup>

    <PrimaryButton type="submit" class="mt-base">Save</PrimaryButton>
  </form>
</template>
