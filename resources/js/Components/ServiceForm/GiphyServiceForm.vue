<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import useNotifications from '@/Composables/useNotifications'
import Panel from '@/Components/Surface/Panel.vue'
import InputHidden from '@/Components/Form/InputHidden.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import Error from '@/Components/Form/Error.vue'
import ReadDocHelp from '@/Components/Util/ReadDocHelp.vue'
import GiphyIcon from '@/Icons/Giphy.vue'
import LabelSuffix from '../Form/LabelSuffix.vue'
import Checkbox from '../Form/Checkbox.vue'
import Label from '../Form/Label.vue'

const props = defineProps({
  form: {
    required: true,
    type: Object
  }
})

const { notify } = useNotifications()
const errors = ref({})

const save = () => {
  errors.value = {}

  router.put(route('mixpost.services.update', { service: 'giphy' }), props.form, {
    preserveScroll: true,
    onSuccess() {
      notify('success', 'Giphy service has been saved')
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
        <span class="mr-xs"><GiphyIcon /></span>
        Giphy
      </div>
    </template>

    <template #description>
      <p>With Giphy you can use GIFs directly in Mixpost.</p>
      <p>
        <a href="https://developers.giphy.com/" class="link" target="_blank">
          Create an app on Giphy Developers</a
        >.
      </p>
      <ReadDocHelp :href="`${$page.props.mixpost.docs_link}/services/media/giphy`" class="mt-xs" />
    </template>

    <HorizontalGroup>
      <template #title>
        <Label for="client_id">API Key <LabelSuffix danger>*</LabelSuffix></Label>
      </template>

      <InputHidden
        id="client_id"
        v-model="form.configuration.client_id"
        :error="errors['configuration.client_id'] !== undefined"
        autocomplete="off"
      />

      <template #footer>
        <Error :message="errors['configuration.client_id']" />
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
</template>
