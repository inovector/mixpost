<script setup>
import UploadProgressItem from '@/Components/Media/UploadProgressItem.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import XIcon from '@/Icons/XMarkMini.vue'
import Panel from '@/Components/Surface/Panel.vue'

defineProps({
  jobs: {
    type: Array,
    required: true
  }
})

const emit = defineEmits(['cancel', 'cancelAll', 'retry'])
</script>
<template>
  <Teleport to="body">
    <div v-if="jobs.length > 0" class="fixed bottom-m right-m z-50 w-80">
      <Panel :with-padding="false" :minified="true" class="overflow-hidden">
        <template #title>Uploading</template>
        <template #action>
          <PureButton
            v-if="jobs.length > 1"
            :destructive-on-hover="true"
            class="text-sm"
            @click="emit('cancelAll')"
          >
            <template #icon>
              <XIcon class="!w-4 !h-4" />
            </template>
            Cancel all
          </PureButton>
        </template>
        <div class="max-h-64 overflow-y-auto flex flex-col gap-xs">
          <UploadProgressItem
            v-for="job in jobs"
            :key="job.id"
            :file-name="job.file.name"
            :progress="job.progress"
            :status="job.status"
            :phase="job.phase"
            :error="job.error"
            @cancel="emit('cancel', job)"
            @retry="emit('retry', job)"
          />
        </div>
      </Panel>
    </div>
  </Teleport>
</template>
