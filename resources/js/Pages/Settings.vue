<script setup>
import AdminLayout from '@/Layouts/Admin.vue'
import { Head, useForm } from '@inertiajs/vue3'
import useNotifications from '@/Composables/useNotifications'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Panel from '@/Components/Surface/Panel.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import Radio from '@/Components/Form/Radio.vue'
import Select from '@/Components/Form/Select.vue'
import Input from '@/Components/Form/Input.vue'
import Error from '@/Components/Form/Error.vue'
import Label from '@/Components/Form/Label.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps(['settings', 'timezone_list'])

const form = useForm(props.settings)

const { notify } = useNotifications()

const save = () => {
  form.put(route('mixpost.settings.update'), {
    onSuccess() {
      notify('success', 'Settings have been saved')
    }
  })
}
</script>
<template>
  <Head title="Settings" />

  <PageHeader title="Settings" />

  <div class="w-full mx-auto row-px row-py">
    <div class="w-full flex flex-col gap-base">
      <Panel>
        <template #title>Notifications</template>
        <template #description>
          This email will receive notifications of lost account connections.
        </template>

        <HorizontalGroup>
          <template #title>
            <Label for="admin_email">Email</Label>
          </template>

          <Input
            id="admin_email"
            v-model="form.admin_email"
            type="email"
            :error="form.errors.admin_email !== undefined"
          />

          <template #footer>
            <Error :message="form.errors.admin_email" />
          </template>
        </HorizontalGroup>
      </Panel>

      <Panel>
        <template #title>Time settings</template>
        <template #description>
          The app will use these settings to display your calendar & analytics.
        </template>

        <HorizontalGroup>
          <template #title>Timezone</template>

          <div>
            <Select v-model="form.timezone">
              <optgroup
                v-for="(list, groupName) in timezone_list"
                :key="groupName"
                :label="groupName"
              >
                <option
                  v-for="(timezoneName, timezoneCode) in list"
                  :key="timezoneCode"
                  :value="timezoneCode"
                >
                  {{ timezoneName }}
                </option>
              </optgroup>
            </Select>
          </div>
        </HorizontalGroup>

        <HorizontalGroup class="mt-base">
          <template #title>Time format</template>

          <div class="flex flex-wrap items-center gap-base">
            <Label wraps-control>
              <Radio v-model:checked="form.time_format" :value="12" />
              12 hour
            </Label>
            <Label wraps-control>
              <Radio v-model:checked="form.time_format" :value="24" />
              24 hour
            </Label>
          </div>
        </HorizontalGroup>

        <HorizontalGroup class="mt-base">
          <template #title>First day of week</template>

          <div class="flex flex-wrap items-center gap-base">
            <Label wraps-control>
              <Radio v-model:checked="form.week_starts_on" :value="0" />
              Sunday
            </Label>
            <Label wraps-control>
              <Radio v-model:checked="form.week_starts_on" :value="1" />
              Monday
            </Label>
          </div>
        </HorizontalGroup>
      </Panel>
    </div>

    <PrimaryButton class="mt-base" @click="save">Save settings</PrimaryButton>
  </div>
</template>
