<script setup>
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import useNotifications from '@/Composables/useNotifications'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import Input from '../Form/Input.vue'
import Label from '../Form/Label.vue'
import Badge from '../DataDisplay/Badge.vue'
import Flex from '../Layout/Flex.vue'
import ConfirmPassword from './ConfirmPassword.vue'
import DangerButton from '../Button/DangerButton.vue'
import TertiaryButton from '../Button/TertiaryButton.vue'

const setup = ref({
  svg: '',
  secret_key: ''
})
const forceActive = ref(false)
const forceDisable = ref(false)
const codeConfirmation = ref('')
const showQrCode = ref(false)
const showRecoveryCodes = ref(false)
const recoveryCodes = ref([])
const showConfirmPassword = ref(false)
const functionToContinue = ref(null)

const { notify } = useNotifications()

const isActive = computed(() => {
  if (forceDisable.value) {
    return false
  }

  return usePage().props.userHasTwoFactorAuthEnabled || forceActive.value === true
})

const enableIsLoading = ref(false)
const enable = () => {
  enableIsLoading.value = true
  axios
    .post(route('mixpost.profile.two-factor-auth.enable'))
    .then(response => {
      showQrCode.value = true
      setup.value = response.data
    })
    .catch(error => catchErrors(error, enable))
    .finally(() => (enableIsLoading.value = false))
}

const confirmIsLoading = ref(false)
const confirm = () => {
  confirmIsLoading.value = true
  axios
    .post(route('mixpost.profile.two-factor-auth.confirm'), {
      code: codeConfirmation.value
    })
    .then(response => {
      forceActive.value = true
      forceDisable.value = false
      showQrCode.value = false
      recoveryCodes.value = response.data.recovery_codes
      showRecoveryCodes.value = true
      codeConfirmation.value = ''
      notify('success', 'Two factor authentication is on')
    })
    .catch(error => catchErrors(error, confirm))
    .finally(() => (confirmIsLoading.value = false))
}

const getRecoveryCodesIsLoading = ref(false)
const getRecoveryCodes = () => {
  getRecoveryCodesIsLoading.value = true
  axios
    .get(route('mixpost.profile.two-factor-auth.showRecoveryCodes'))
    .then(response => {
      recoveryCodes.value = response.data.recovery_codes
      showRecoveryCodes.value = true
    })
    .catch(error => catchErrors(error, getRecoveryCodes))
    .finally(() => (getRecoveryCodesIsLoading.value = false))
}

const regenerateRecoveryCodesIsLoading = ref(false)
const regenerateRecoveryCodes = () => {
  regenerateRecoveryCodesIsLoading.value = true
  axios
    .post(route('mixpost.profile.two-factor-auth.regenerateRecoveryCodes'))
    .then(response => {
      recoveryCodes.value = response.data.recovery_codes
      showRecoveryCodes.value = true
    })
    .catch(error => catchErrors(error, regenerateRecoveryCodes))
    .finally(() => (regenerateRecoveryCodesIsLoading.value = false))
}

const disableIsLoading = ref(false)
const disable = () => {
  disableIsLoading.value = true
  axios
    .delete(route('mixpost.profile.two-factor-auth.disable'))
    .then(() => {
      forceDisable.value = true
      forceActive.value = false
      showRecoveryCodes.value = false
      recoveryCodes.value = []
      notify('success', 'Two factor authentication is off')
    })
    .catch(error => catchErrors(error, disable))
    .finally(() => (disableIsLoading.value = false))
}

const cancelSetup = () => {
  showQrCode.value = false
  codeConfirmation.value = ''
}

// A 422 with confirm_password means the password has to be confirmed first; the action runs again after that.
const catchErrors = (error, fnc) => {
  if (error.response?.status === 422) {
    if (error.response.data.errors.confirm_password) {
      functionToContinue.value = fnc
      showConfirmPassword.value = true
    }

    if (error.response.data.errors.code) {
      notify('error', error.response.data.errors.code[0])
    }

    return
  }

  notify('error', 'Something went wrong. Please try again.')
}

const passwordConfirmed = () => {
  showConfirmPassword.value = false

  if (functionToContinue.value) {
    functionToContinue.value()
    functionToContinue.value = null
  }
}
</script>
<template>
  <div>
    <div>
      When two factor authentication is on, signing in asks for a code from an authenticator app on
      your phone, such as Google Authenticator or 1Password, after your password.
    </div>

    <div class="mt-base">
      <Badge v-if="isActive" variant="success">Enabled</Badge>
      <Badge v-else variant="error">Disabled</Badge>
    </div>

    <div v-if="showQrCode" class="mt-base">
      <Flex class="w-full relative rounded-default border border-border p-xs">
        <div class="shrink-0" v-html="setup.svg" />

        <Flex class="justify-center items-center w-full">
          <div class="text-center">
            <div class="text-fg-neutral-secondary">Setup key</div>
            <div class="font-medium font-mono break-all">{{ setup.secret_key }}</div>
          </div>
        </Flex>
      </Flex>

      <div class="mt-m">
        Scan the QR code with your authenticator app, or enter the setup key, then type the code the
        app shows.
      </div>

      <form @submit.prevent="confirm">
        <HorizontalGroup class="mt-base">
          <template #title>
            <Label for="code">Code</Label>
          </template>

          <Input
            id="code"
            v-model="codeConfirmation"
            type="text"
            inputmode="numeric"
            class="w-full"
            autocomplete="one-time-code"
          />
        </HorizontalGroup>

        <Flex class="mt-base">
          <PrimaryButton type="submit" :disabled="confirmIsLoading" :is-loading="confirmIsLoading"
            >Confirm
          </PrimaryButton>

          <TertiaryButton @click="cancelSetup">Cancel</TertiaryButton>
        </Flex>
      </form>
    </div>

    <div v-if="isActive">
      <div v-if="showRecoveryCodes" class="mt-base">
        <div>
          Store these recovery codes somewhere safe, such as a password manager. Each one signs you
          in once if you lose your phone.
        </div>

        <div class="mt-xs bg-container-neutral-strong rounded-default p-m">
          <div v-for="code in recoveryCodes" :key="code" class="mb-xs font-mono font-medium">
            {{ code }}
          </div>
        </div>
      </div>

      <Flex class="mt-base">
        <PrimaryButton
          v-if="showRecoveryCodes"
          :disabled="regenerateRecoveryCodesIsLoading"
          :is-loading="regenerateRecoveryCodesIsLoading"
          @click="regenerateRecoveryCodes"
        >
          Regenerate recovery codes
        </PrimaryButton>

        <PrimaryButton
          v-else
          :disabled="getRecoveryCodesIsLoading"
          :is-loading="getRecoveryCodesIsLoading"
          @click="getRecoveryCodes"
          >Show recovery codes
        </PrimaryButton>

        <DangerButton :disabled="disableIsLoading" :is-loading="disableIsLoading" @click="disable"
          >Disable
        </DangerButton>
      </Flex>
    </div>

    <PrimaryButton
      v-if="!isActive && !showQrCode"
      :disabled="enableIsLoading"
      :is-loading="enableIsLoading"
      class="mt-base"
      @click="enable"
      >Enable
    </PrimaryButton>
  </div>

  <ConfirmPassword
    :show="showConfirmPassword"
    @confirm="passwordConfirmed"
    @close="showConfirmPassword = false"
  />
</template>
