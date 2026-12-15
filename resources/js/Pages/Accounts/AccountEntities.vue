<script setup>
import { ref } from 'vue'
import { router, Head } from '@inertiajs/vue3'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Panel from '@/Components/Surface/Panel.vue'
import Checkbox from '@/Components/Form/Checkbox.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import NoResult from '@/Components/Util/NoResult.vue'

const title = 'Account Entities'

const props = defineProps({
  provider: {
    required: true,
    type: String
  },
  entities: {
    required: true,
    type: Array
  }
})

const form = ref({
  selected: []
})

const save = () => {
  if (!form.value.selected.length) {
    return
  }

  router.post(
    route('mixpost.accounts.entities.store', {
      provider: props.provider
    }),
    {
      items: form.value.selected
    }
  )
}
</script>
<template>
  <Head :title="title" />

  <div class="w-full mx-auto">
    <PageHeader
      title="Choose entity"
      description="Select the social entities you want to connect"
    />

    <div class="mt-base row-px">
      <Panel>
        <div v-for="entity in entities" :key="entity.id" class="mb-s last:mb-0">
          <label class="flex items-center cursor-pointer">
            <Checkbox v-model:checked="form.selected" :value="entity.id" class="mr-m" />

            <span class="flex items-center">
              <template v-if="entity.image">
                <img
                  :src="entity.image"
                  class="rounded-full w-8 h-8 object-cover mr-xs border border-border"
                  alt="Image"
                />
              </template>
              <template v-else>
                <div class="rounded-full w-8 h-8 object-cover mr-xs border border-border" />
              </template>
              <span>
                <span class="font-semibold">
                  <span>{{ entity.name }}</span>
                  <span
                    v-if="
                      entity.data &&
                      Object.prototype.hasOwnProperty.call(entity.data, 'suffix') &&
                      entity.data.suffix.value
                    "
                  >
                    ({{ entity.data.suffix.value }})
                  </span>
                </span>
                <span v-if="entity.connected" class="block text-fg-success text-sm font-medium">
                  Connected</span
                >
              </span>
            </span>
          </label>
        </div>

        <template v-if="!entities.length">
          <NoResult />
        </template>
      </Panel>

      <div v-if="entities.length">
        <PrimaryButton class="mt-base" :disabled="!form.selected.length" @click="save">
          Finish Connection</PrimaryButton
        >
      </div>
    </div>
  </div>
</template>
