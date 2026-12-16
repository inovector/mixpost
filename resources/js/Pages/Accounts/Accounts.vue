<script setup>
import { ref } from 'vue'
import { router, Head } from '@inertiajs/vue3'
import useNotifications from '@/Composables/useNotifications'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Panel from '@/Components/Surface/Panel.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import Account from '@/Components/Account/Account.vue'
import AddAccountModal from '@/Components/Account/AddAccountModal.vue'
import NoAccountsConnected from '@/Components/Account/NoAccountsConnected.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import Dropdown from '@/Components/Dropdown/Dropdown.vue'
import DropdownItem from '@/Components/Dropdown/DropdownItem.vue'
import AlertUnconfiguredService from '@/Components/Service/AlertUnconfiguredService.vue'
import EllipsisVerticalIcon from '@/Icons/EllipsisVerticalMini.vue'
import RefreshIcon from '@/Icons/ArrowPathMini.vue'
import KeyIcon from '@/Icons/KeyMini.vue'
import ArrowTopRightOnSquareIcon from '@/Icons/ArrowTopRightOnSquareMini.vue'
import TrashIcon from '@/Icons/TrashMini.vue'
import PlusIcon from '@/Icons/PlusMini.vue'

const title = 'Accounts'

const { notify } = useNotifications()

const addAccountModal = ref(false)
const confirmationAccountDeletion = ref(null)
const accountIsDeleting = ref(false)

const updateAccount = accountUuid => {
  router.put(
    route('mixpost.accounts.update', { account: accountUuid }),
    {},
    {
      preserveScroll: true,
      onSuccess(response) {
        if (response.props.flash.error) {
          return
        }

        notify('success', 'The account has been updated')
      }
    }
  )
}

// Runs the authorization again to restore a lost connection. Server-based networks reuse the server
// stored on the account, so the user needn't enter it again.
const reauthenticate = account => {
  const data = {}

  if (account.provider === 'mastodon' || account.provider === 'pixelfed') {
    data.server = account.data?.server
  }

  if (account.provider === 'bluesky') {
    data.service = 'custom'
    data.server = account.data?.server
  }

  router.post(route('mixpost.accounts.add', { provider: account.provider }), data, {
    preserveScroll: true,
    onError: errors => {
      notify('error', Object.values(errors)[0])
    }
  })
}

const deleteAccount = () => {
  router.delete(route('mixpost.accounts.delete', { account: confirmationAccountDeletion.value }), {
    preserveScroll: true,
    onStart() {
      accountIsDeleting.value = true
    },
    onSuccess() {
      confirmationAccountDeletion.value = null
      notify('success', 'Account deleted')
    },
    onFinish() {
      accountIsDeleting.value = false
    }
  })
}

const closeConfirmationAccountDeletion = () => {
  if (accountIsDeleting.value) {
    return
  }

  confirmationAccountDeletion.value = null
}
</script>
<template>
  <Head :title="title" />

  <div class="w-full mx-auto">
    <PageHeader
      :title="title"
      :description="$page.props.accounts.length ? 'Connect a social account you\'d like to manage.' : ''"
    />

    <div class="w-full mx-auto row-px row-py">
      <AlertUnconfiguredService :is-configured="$page.props.is_configured_service" />

      <NoAccountsConnected v-if="!$page.props.accounts.length" @connect="addAccountModal = true" />

      <template v-else>
        <div class="flex flex-wrap items-center gap-xs">
          <PrimaryButton size="sm" @click="addAccountModal = true">
            <template #icon>
              <PlusIcon />
            </template>
            Connect account
          </PrimaryButton>
        </div>

        <!-- The column count comes from the card's own width, not from breakpoints, and stops at
             six: no card is narrower than a sixth of the row, less the five gaps. -->
        <div
          class="mt-base w-full grid grid-cols-[repeat(auto-fill,minmax(max(13.75rem,calc((100%-5*var(--spacing-base))/6)),1fr))] gap-base"
        >
          <template v-for="account in $page.props.accounts" :key="account.id">
            <Panel class="relative" fill>
              <div class="h-full flex flex-col justify-center">
                <Account
                  class="self-center"
                  size="lg"
                  :img-url="account.image"
                  :provider="account.provider"
                  :name="account.name"
                  :active="true"
                  :warning-message="account.authorized ? '' : 'Unauthorized'"
                />

                <div class="mt-s font-medium text-center wrap-break-word">
                  {{ account.name }}
                </div>

                <div class="mt-xxs text-sm text-center text-fg-neutral-secondary">
                  Added: {{ account.created_at }}
                </div>
              </div>

              <div class="absolute top-0 right-0 mt-s mr-s">
                <Dropdown>
                  <template #trigger>
                    <PureButton aria-label="More actions">
                      <EllipsisVerticalIcon />
                    </PureButton>
                  </template>
                  <template #content>
                    <DropdownItem
                      v-if="account.external_account_url"
                      as="a"
                      :href="account.external_account_url"
                      target="_blank"
                      rel="noopener noreferrer"
                    >
                      <template #icon>
                        <ArrowTopRightOnSquareIcon />
                      </template>
                      View profile
                    </DropdownItem>
                    <DropdownItem as="button" @click="updateAccount(account.uuid)">
                      <template #icon>
                        <RefreshIcon />
                      </template>
                      Update
                    </DropdownItem>
                    <DropdownItem as="button" @click="reauthenticate(account)">
                      <template #icon>
                        <KeyIcon />
                      </template>
                      Re-authenticate
                    </DropdownItem>
                    <DropdownItem as="button" @click="confirmationAccountDeletion = account.uuid">
                      <template #icon>
                        <TrashIcon class="text-fg-danger" />
                      </template>
                      Delete
                    </DropdownItem>
                  </template>
                </Dropdown>
              </div>
            </Panel>
          </template>
        </div>
      </template>
    </div>
  </div>

  <ConfirmationModal
    :show="confirmationAccountDeletion !== null"
    variant="danger"
    @close="closeConfirmationAccountDeletion"
  >
    <template #header>Delete account</template>
    <template #body>Are you sure you want to delete this account?</template>
    <template #footer>
      <TertiaryButton :disabled="accountIsDeleting" @click="closeConfirmationAccountDeletion">
        Cancel
      </TertiaryButton>
      <DangerButton
        :is-loading="accountIsDeleting"
        :disabled="accountIsDeleting"
        @click="deleteAccount"
      >
        Delete
      </DangerButton>
    </template>
  </ConfirmationModal>

  <AddAccountModal :show="addAccountModal" @close="addAccountModal = false" />
</template>
