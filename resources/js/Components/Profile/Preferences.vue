<script setup>
import useNotifications from '@/Composables/useNotifications'
import useAppearance from '@/Composables/useAppearance'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import Radio from '@/Components/Form/Radio.vue'
import Label from '@/Components/Form/Label.vue'
import Select from '@/Components/Form/Select.vue'
import Error from '@/Components/Form/Error.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'

const props = defineProps({
  form: {
    type: Object,
    required: true
  },
  timezoneList: {
    type: Object,
    required: true
  }
})

const { notify } = useNotifications()
const { setPreference } = useAppearance()

const APPEARANCES = [
  { value: 'light', label: 'Light' },
  { value: 'dark', label: 'Dark' },
  { value: 'system', label: 'System' }
]

const save = () => {
  props.form.put(route('mixpost.profile.updatePreferences'), {
    preserveScroll: true,
    onSuccess() {
      setPreference(props.form.appearance)
      notify('success', 'Preferences have been updated')
    }
  })
}
</script>
<template>
  <div>
    <Error v-for="(error, key) in form.errors" :key="key" :message="error" class="mb-xs" />

    <!-- Lite is English only. The picker shows where the other languages would be and opens the
         upgrade modal; the select itself takes no clicks, so any click lands on the trigger. -->
    <HorizontalGroup>
      <template #title>Language</template>

      <UpgradePro placement="profile_language">
        <template #trigger>
          <div class="flex items-center gap-xs cursor-pointer">
            <Select model-value="en" class="pointer-events-none" tabindex="-1" aria-label="Language">
              <option value="en">English</option>
            </Select>
            <ProLabel class="shrink-0" />
          </div>
        </template>
      </UpgradePro>
    </HorizontalGroup>

    <HorizontalGroup class="mt-base">
      <template #title>Timezone</template>

      <div>
        <Select v-model="form.timezone">
          <optgroup v-for="(list, groupName) in timezoneList" :key="groupName" :label="groupName">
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

    <HorizontalGroup class="mt-base">
      <template #title>Appearance</template>
      <template #description>
        Choose light or dark mode, or switch your mode automatically based on your system settings.
      </template>

      <div class="flex flex-wrap items-center gap-base">
        <Label v-for="option in APPEARANCES" :key="option.value" wraps-control>
          <Radio v-model:checked="form.appearance" :value="option.value" />
          {{ option.label }}
        </Label>
      </div>
    </HorizontalGroup>

    <PrimaryButton class="mt-base" @click="save">Save</PrimaryButton>
  </div>
</template>
