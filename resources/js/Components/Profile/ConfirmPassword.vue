<script setup>
import { useForm } from '@inertiajs/vue3'
import DialogModal from '../Modal/DialogModal.vue'
import TertiaryButton from '../Button/TertiaryButton.vue'
import PrimaryButton from '../Button/PrimaryButton.vue'
import Label from '../Form/Label.vue'
import Input from '../Form/Input.vue'
import HorizontalGroup from '../Layout/HorizontalGroup.vue'
import Error from '../Form/Error.vue'

defineProps({
  show: {
    type: Boolean,
    default: true
  }
})

const emit = defineEmits(['close', 'confirm'])

const form = useForm({
  password: ''
})

const close = () => {
  form.reset()
  form.clearErrors()
  emit('close')
}

const confirm = () => {
  form.post(route('mixpost.profile.confirmPassword'), {
    preserveScroll: true,
    onSuccess() {
      form.reset()
      emit('confirm')
    }
  })
}
</script>
<template>
  <DialogModal
    :show="show"
    max-width="lg"
    :closeable="true"
    :scrollable-body="true"
    z-index-class="z-30"
    @close="close"
  >
    <template #header>Confirm password</template>

    <template #body>
      <form v-if="show" @submit.prevent="confirm">
        <div>For your security, please confirm your password to continue.</div>

        <HorizontalGroup class="mt-base">
          <template #title>
            <Label for="confirm_password">Password</Label>
          </template>

          <Input
            id="confirm_password"
            v-model="form.password"
            :error="!!form.errors.password"
            type="password"
            class="w-full"
            autocomplete="current-password"
            autofocus
          />

          <template #footer>
            <Error :message="form.errors.password" />
          </template>
        </HorizontalGroup>
      </form>
    </template>

    <template #footer>
      <TertiaryButton @click="close">Cancel</TertiaryButton>
      <PrimaryButton :disabled="form.processing" :is-loading="form.processing" @click="confirm"
        >Confirm
      </PrimaryButton>
    </template>
  </DialogModal>
</template>
