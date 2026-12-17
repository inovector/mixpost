<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import NProgress from 'nprogress'
import useNotifications from '@/Composables/useNotifications'
import Panel from '@/Components/Surface/Panel.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import ProviderIcon from '@/Components/Account/ProviderIcon.vue'
import TrashIcon from '@/Icons/TrashMini.vue'
import RefreshIcon from '@/Icons/ArrowPathMini.vue'

// The apps Mixpost registers on Mastodon or Pixelfed servers, one per server, created when the first
// account from that server is connected.
const props = defineProps({
  provider: {
    type: String,
    required: true
  },
  name: {
    type: String,
    required: true
  },
  servers: {
    type: Array,
    default: () => []
  },
  deleteRoute: {
    type: String,
    required: true
  },
  recreateRoute: {
    type: String,
    required: true
  }
})

const { notify } = useNotifications()

const confirmDeleteServer = ref(null)
const isDeleting = ref(false)

const confirmRecreateServer = ref(null)
const isRecreating = ref(false)

const deleteApp = () => {
  router.delete(route(props.deleteRoute), {
    data: { server: confirmDeleteServer.value },
    preserveScroll: true,
    onStart() {
      isDeleting.value = true
    },
    onSuccess() {
      confirmDeleteServer.value = null
      notify('success', `${props.name} service has been deleted`)
    },
    onFinish() {
      isDeleting.value = false
    }
  })
}

const closeDeleteConfirmation = () => {
  if (isDeleting.value) {
    return
  }

  confirmDeleteServer.value = null
}

const recreateApp = () => {
  NProgress.start()
  isRecreating.value = true

  axios
    .post(route(props.recreateRoute), { server: confirmRecreateServer.value })
    .then(() => {
      confirmRecreateServer.value = null
      notify('success', `${props.name} service has been saved`)
    })
    .catch(error => {
      notify('error', error.response?.data?.error || 'Something went wrong')
    })
    .finally(() => {
      isRecreating.value = false
      NProgress.done()
    })
}

const closeRecreateConfirmation = () => {
  if (isRecreating.value) {
    return
  }

  confirmRecreateServer.value = null
}
</script>
<template>
  <Panel>
    <template #title>
      <div class="flex items-center">
        <span class="mr-xs">
          <ProviderIcon :provider="provider" />
        </span>
        <span>{{ name }}</span>
      </div>
    </template>

    <template #description>
      {{ name }} applications are created automatically when users connect their accounts. You can
      manage them here.
    </template>

    <table v-if="servers.length" class="w-full">
      <thead>
        <tr class="border-b border-border">
          <th class="text-left pb-s font-medium">Server</th>
          <th class="text-right pb-s font-medium"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="server in servers"
          :key="server.id"
          class="border-b border-border-light-neutral last:border-b-0"
        >
          <td class="py-s wrap-anywhere">{{ server.server }}</td>
          <td class="py-s text-right">
            <div class="flex items-center justify-end gap-xs">
              <PrimaryButton size="sm" @click="confirmRecreateServer = server.server">
                <template #icon>
                  <RefreshIcon />
                </template>
                Recreate
              </PrimaryButton>
              <DangerButton size="sm" @click="confirmDeleteServer = server.server">
                <template #icon>
                  <TrashIcon />
                </template>
                Delete
              </DangerButton>
            </div>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-else class="text-fg-neutral-primary">
      No {{ name }} applications have been created yet.
    </div>
  </Panel>

  <ConfirmationModal
    :show="confirmDeleteServer !== null"
    variant="danger"
    @close="closeDeleteConfirmation"
  >
    <template #header>Delete {{ name }} Application</template>
    <template #body>
      Are you sure you want to delete this {{ name }} application? All associated accounts will be
      set to unauthorized.
    </template>
    <template #footer>
      <TertiaryButton :disabled="isDeleting" @click="closeDeleteConfirmation">Cancel</TertiaryButton>
      <DangerButton :is-loading="isDeleting" :disabled="isDeleting" @click="deleteApp">
        Delete
      </DangerButton>
    </template>
  </ConfirmationModal>

  <ConfirmationModal
    :show="confirmRecreateServer !== null"
    variant="warning"
    @close="closeRecreateConfirmation"
  >
    <template #header>Recreate {{ name }} Application</template>
    <template #body>
      Are you sure you want to recreate this {{ name }} application? All {{ name }} accounts from
      this server will need to re-authorize.
    </template>
    <template #footer>
      <TertiaryButton :disabled="isRecreating" @click="closeRecreateConfirmation">
        Cancel
      </TertiaryButton>
      <PrimaryButton :is-loading="isRecreating" :disabled="isRecreating" @click="recreateApp">
        Recreate
      </PrimaryButton>
    </template>
  </ConfirmationModal>
</template>
