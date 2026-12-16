<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import MinimalLayout from '@/Layouts/Minimal.vue'
import Panel from '@/Components/Surface/Panel.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import Flex from '@/Components/Layout/Flex.vue'
import Error from '@/Components/Form/Error.vue'
import Input from '@/Components/Form/Input.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'

defineOptions({ layout: MinimalLayout })

const CODE = 'code'
const RECOVERY_CODE = 'recovery_code'

const type = ref(CODE)

const form = useForm({
  code: '',
  recovery_code: ''
})

const isUsingAppCode = computed(() => type.value === CODE)

const switchType = () => {
  type.value = isUsingAppCode.value ? RECOVERY_CODE : CODE
  form.reset()
  form.clearErrors()
}

const submit = () => {
  form.post(route('mixpost.two-factor.login'), {
    onFinish: () => form.reset()
  })
}
</script>
<template>
  <Head title="Sign in" />

  <div class="w-full sm:max-w-(--container-lg) mx-auto">
    <form @submit.prevent="submit">
      <Panel>
        <template #title>Two factor authentication</template>

        <template #description>
          <span v-if="isUsingAppCode">Enter the code from your authenticator app.</span>
          <span v-else>Enter one of your recovery codes.</span>
        </template>

        <Error v-for="(error, key) in form.errors" :key="key" :message="error" class="mb-xs" />

        <HorizontalGroup v-if="isUsingAppCode">
          <template #title>
            <label for="code">Code</label>
          </template>

          <Input
            id="code"
            v-model="form.code"
            :error="!!form.errors.code"
            type="text"
            inputmode="numeric"
            autocomplete="one-time-code"
            class="w-full"
            autofocus
            required
          />
        </HorizontalGroup>

        <HorizontalGroup v-else>
          <template #title>
            <label for="recovery_code">Recovery code</label>
          </template>

          <Input
            id="recovery_code"
            v-model="form.recovery_code"
            :error="!!form.errors.recovery_code"
            type="text"
            autocomplete="off"
            class="w-full"
            autofocus
            required
          />
        </HorizontalGroup>

        <Flex class="justify-between mt-base">
          <PrimaryButton :disabled="form.processing" :is-loading="form.processing" type="submit">
            Log in
          </PrimaryButton>

          <button type="button" class="link-primary" @click="switchType">
            {{ isUsingAppCode ? 'Use a recovery code' : 'Use an authentication code' }}
          </button>
        </Flex>

        <div class="mt-m">
          <Link :href="route('mixpost.login')" class="link-primary">Back to sign in</Link>
        </div>
      </Panel>
    </form>
  </div>
</template>
