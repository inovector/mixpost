<script setup>
import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { nanoid } from 'nanoid'
import useNotifications from '@/Composables/useNotifications'
import UploadProgressPanel from '@/Components/Media/UploadProgressPanel.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import GhostButton from '@/Components/Button/GhostButton.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import FolderIcon from '@/Icons/FolderMini.vue'
import LinkIcon from '@/Icons/LinkMini.vue'
import SparklesIcon from '@/Icons/SparklesMini.vue'
import ArrowUpTrayIcon from '@/Icons/ArrowUpTray.vue'
import ArrowUpTrayMiniIcon from '@/Icons/ArrowUpTrayMini.vue'

const props = defineProps({
  toggleSelect: {
    type: Function
  },
  mimeTypes: {
    type: Array,
    default: () => []
  }
})

const emit = defineEmits(['uploaded'])

const { notify } = useNotifications()

const mimeTypes = props.mimeTypes.length ? props.mimeTypes : usePage().props.mixpost.mime_types

// What Mixpost Pro adds to the uploader, shown here so it is known to exist.
const proActions = [
  { key: 'folder', label: 'Upload folder', icon: FolderIcon },
  { key: 'ai', label: 'AI', icon: SparklesIcon },
  { key: 'url', label: 'From URL', icon: LinkIcon }
]

const FORMAT_LABELS = {
  'image/jpg': 'jpg',
  'image/jpeg': 'jpeg',
  'image/png': 'png',
  'image/gif': 'gif',
  'image/webp': 'webp',
  'video/mp4': 'mp4',
  'video/x-m4v': 'm4v',
  'video/quicktime': 'mov'
}

const formatLabel = mime => FORMAT_LABELS[mime] || mime.split('/')[1] || mime

const fileExtension = name => {
  const index = name.lastIndexOf('.')

  return index > 0 ? name.slice(index + 1).toLowerCase() : ''
}

const supportedFormats = computed(() => [...new Set(mimeTypes.map(formatLabel))].join(', '))

const filterFiles = files => {
  const items = Array.from(files)
  const notified = new Set()

  items
    .filter(file => !mimeTypes.includes(file.type))
    .forEach(file => {
      const format = fileExtension(file.name) || (file.type ? formatLabel(file.type) : file.name)

      if (notified.has(format)) {
        return
      }

      notified.add(format)
      notify('error', `The ${format} format is not supported. Supported formats: ${supportedFormats.value}`)
    })

  return items.filter(file => mimeTypes.includes(file.type))
}

const input = ref(null)

const browseFiles = () => {
  input.value.click()
}

const onBrowse = e => {
  const files = filterFiles(e.target.files)

  input.value.value = null

  if (files.length) {
    dispatch(files)
  }
}

// A dropped folder reaches the page as an entry with no type: it is skipped, since uploading a
// folder with its structure is part of Mixpost Pro.
const uploadDrop = dataTransfer => {
  const entries = Array.from(dataTransfer.items || [])
  const hasFolders = entries.some(item => item.webkitGetAsEntry?.()?.isDirectory)

  if (hasFolders) {
    notify('info', 'Uploading folders is available in Mixpost Pro.')
  }

  const files = entries.length
    ? entries
        .filter(item => item.kind === 'file' && !item.webkitGetAsEntry?.()?.isDirectory)
        .map(item => item.getAsFile())
        .filter(Boolean)
    : Array.from(dataTransfer.files)

  const accepted = filterFiles(files)

  if (accepted.length) {
    dispatch(accepted)
  }
}

defineExpose({ uploadDrop })

const uploadJobs = ref([])
const pending = ref([])
const active = ref(null)

const getJob = jobId => uploadJobs.value.find(job => job.id === jobId)

const dispatch = files => {
  files.forEach(enqueue)
}

const enqueue = file => {
  const id = nanoid()

  uploadJobs.value.push({
    id,
    file,
    progress: 0,
    status: 'pending',
    error: null,
    cancelled: false,
    abortController: null
  })

  pending.value.push(id)

  if (!active.value) {
    startNext()
  }
}

// One file at a time, so the progress of each is readable and the server is not flooded.
const startNext = () => {
  active.value = pending.value.shift() ?? null

  if (!active.value) {
    return
  }

  const job = getJob(active.value)

  if (!job) {
    startNext()
    return
  }

  upload(job)
}

const upload = job => {
  const jobId = job.id
  const formData = new FormData()
  formData.append('file', job.file)

  job.status = 'uploading'
  job.abortController = new AbortController()

  axios
    .post(route('mixpost.media.upload'), formData, {
      signal: job.abortController.signal,
      onUploadProgress: progressEvent => {
        if (progressEvent.total) {
          job.progress = Math.round((progressEvent.loaded / progressEvent.total) * 100)
        }
      }
    })
    .then(response => {
      if (job.cancelled) {
        return
      }

      job.status = 'complete'
      job.progress = 100

      emit('uploaded', response.data)
      props.toggleSelect?.(response.data)
    })
    .catch(error => {
      if (job.cancelled) {
        return
      }

      job.status = 'error'
      job.error = error.response?.data?.message || error.message || 'Upload failed'
    })
    .finally(() => {
      // A cancelled job has already handed its slot to the next one.
      if (active.value === jobId) {
        startNext()
      }
    })
}

const cancelUpload = job => {
  job.cancelled = true
  job.abortController?.abort()

  pending.value = pending.value.filter(id => id !== job.id)
  uploadJobs.value = uploadJobs.value.filter(uploadJob => uploadJob.id !== job.id)

  if (active.value === job.id) {
    startNext()
  }
}

const retryUpload = job => {
  cancelUpload(job)
  dispatch([job.file])
}

const cancelAllUploads = () => {
  uploadJobs.value.forEach(job => {
    job.cancelled = true
    job.abortController?.abort()
  })

  pending.value = []
  active.value = null
  uploadJobs.value = []
}

const activeUploadJobs = computed(() => uploadJobs.value.filter(job => job.status !== 'complete'))

// Finished files leave the panel once nothing else is on its way.
watch(
  () => activeUploadJobs.value.length,
  remaining => {
    if (!remaining && uploadJobs.value.length) {
      uploadJobs.value = []
    }
  }
)
</script>
<template>
  <div
    class="relative w-full flex flex-col items-stretch gap-s sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:gap-x-m rounded-default p-m border border-border-medium-neutral bg-surface"
  >
    <!-- A phone has nothing to drag from, so the field there is a plain button to pick files. -->
    <div class="sm:hidden flex flex-col items-center gap-xs text-center">
      <SecondaryButton class="w-full justify-center" @click="browseFiles">
        <template #icon>
          <ArrowUpTrayMiniIcon />
        </template>
        Upload files
      </SecondaryButton>

      <span class="text-sm text-fg-neutral-secondary">Image and video only</span>
    </div>

    <div class="hidden sm:flex items-center gap-s min-w-0">
      <div class="flex">
        <ArrowUpTrayIcon class="shrink-0 text-fg-neutral-secondary" />
      </div>
      <div class="min-w-0 sm:truncate">
        <span>Drag & drop files here, or</span>
        <label
          for="browse"
          class="ml-xs cursor-pointer text-primary-500 hover:text-primary-700 active:text-primary-700 focus:outline-hidden focus:text-primary-700 transition-colors ease-in-out duration-200"
        >
          Browse
        </label>
        <span class="block sm:inline-block sm:ml-xs text-sm text-fg-neutral-secondary">
          Image and video only
        </span>
      </div>
    </div>

    <div
      class="flex flex-wrap items-center justify-center sm:justify-start gap-x-xs sm:gap-x-m gap-y-xs shrink-0 [&>*]:whitespace-nowrap"
    >
      <UpgradePro v-for="action in proActions" :key="action.key" :placement="`media_upload_${action.key}`">
        <template #trigger>
          <GhostButton
            size="sm"
            class="text-fg-neutral-tertiary!"
            :class="{ 'max-sm:hidden': action.key === 'folder' }"
          >
            <template #icon>
              <component :is="action.icon" class="size-4!" />
            </template>
            <span class="inline-flex items-center gap-xs">
              {{ action.label }}
              <ProLabel :with-title="false" padding-class="p-[1px]" />
            </span>
          </GhostButton>
        </template>
      </UpgradePro>
    </div>
  </div>

  <UploadProgressPanel
    :jobs="activeUploadJobs"
    @cancel="cancelUpload"
    @cancel-all="cancelAllUploads"
    @retry="retryUpload"
  />

  <input
    id="browse"
    ref="input"
    type="file"
    :accept="mimeTypes.join(',')"
    multiple="multiple"
    class="hidden"
    @change="onBrowse"
  />
</template>
