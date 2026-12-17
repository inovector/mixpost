<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import NProgress from 'nprogress'
import useNotifications from '@/Composables/useNotifications'
import Panel from '@/Components/Surface/Panel.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import WarningButton from '@/Components/Button/WarningButton.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import Error from '@/Components/Form/Error.vue'
import Checkbox from '@/Components/Form/Checkbox.vue'
import Label from '@/Components/Form/Label.vue'
import LabelSuffix from '@/Components/Form/LabelSuffix.vue'
import InputHidden from '@/Components/Form/InputHidden.vue'
import ReadDocHelp from '@/Components/Util/ReadDocHelp.vue'
import ClipboardCard from '@/Components/Util/ClipboardCard.vue'
import BlueskyIcon from '@/Icons/Bluesky.vue'

const props = defineProps({
  form: {
    required: true,
    type: Object
  }
})

const { notify } = useNotifications()
const errors = ref({})
const confirmNewKey = ref(false)
const isGenerating = ref(false)

// A new key signs the connected accounts out, so replacing one asks first.
const newPrivateKey = () => {
  if (props.form.configuration.private_key) {
    confirmNewKey.value = true

    return
  }

  generatePrivateKey()
}

const generatePrivateKey = () => {
  isGenerating.value = true
  NProgress.start()

  axios
    .post(route('mixpost.services.generateBlueskyPrivateKey'))
    .then(response => {
      props.form.configuration.private_key = response.data.private_key
      confirmNewKey.value = false

      notify('success', 'New private key generated. Save the form to apply it.')
    })
    .catch(() => notify('error', 'The private key could not be generated. Try again!'))
    .finally(() => {
      isGenerating.value = false
      NProgress.done()
    })
}

const save = () => {
  errors.value = {}

  router.put(route('mixpost.services.update', { service: 'bluesky' }), props.form, {
    preserveScroll: true,
    onSuccess() {
      notify('success', 'Bluesky service have been saved')
    },
    onError: err => {
      errors.value = err
    }
  })
}
</script>
<template>
  <Panel>
    <template #title>
      <div class="flex items-center">
        <span class="mr-xs"><BlueskyIcon class="text-bluesky" /></span>
        <span>Bluesky</span>
      </div>
    </template>

    <template #description>
      Bluesky needs no app. Generate a private key: Mixpost signs in to Bluesky with it.
      <ReadDocHelp :href="`${$page.props.mixpost.docs_link}/services/social/bluesky`" class="mt-xs" />
    </template>

    <HorizontalGroup>
      <template #title>
        <Label for="private_key">Private Key <LabelSuffix danger>*</LabelSuffix></Label>
      </template>

      <div>
        <InputHidden
          id="private_key"
          v-model="form.configuration.private_key"
          :error="errors['configuration.private_key'] !== undefined"
          :disabled="true"
          class="mb-xs"
          autocomplete="off"
        />
        <PureButton :link-style="true" :disabled="isGenerating" @click="newPrivateKey">
          Generate new private key
        </PureButton>
      </div>

      <template #footer>
        <Error :message="errors['configuration.private_key']" />
      </template>
    </HorizontalGroup>

    <HorizontalGroup class="mt-base">
      <template #title>Status</template>

      <Label wraps-control>
        <Checkbox v-model:checked="form.active" />
        Active
      </Label>

      <template #footer>
        <Error :message="errors.active" />
      </template>
    </HorizontalGroup>

    <PrimaryButton class="mt-base" @click="save">Save</PrimaryButton>
  </Panel>

  <Panel class="mt-base">
    <template #title>Client metadata URL</template>
    <template #description>
      Bluesky reads this address to identify your Mixpost, so it must be reachable from the internet
      over HTTPS.
    </template>

    <ClipboardCard full-width>{{ route('mixpost.blueskyOauth.clientMeta') }}</ClipboardCard>
  </Panel>

  <ConfirmationModal :show="confirmNewKey" variant="warning" @close="confirmNewKey = false">
    <template #header>Generate new private key</template>
    <template #body>
      The Bluesky accounts connected with the current key will have to be connected again.
    </template>
    <template #footer>
      <TertiaryButton :disabled="isGenerating" @click="confirmNewKey = false">Cancel</TertiaryButton>
      <WarningButton :is-loading="isGenerating" :disabled="isGenerating" @click="generatePrivateKey">
        Generate
      </WarningButton>
    </template>
  </ConfirmationModal>
</template>
