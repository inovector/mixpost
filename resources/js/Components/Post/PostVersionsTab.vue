<script setup>
import {computed, ref} from "vue";
import usePost from "@/Composables/usePost";
import usePostVersions from "@/Composables/usePostVersions";
import Dropdown from "@/Components/Dropdown/Dropdown.vue";
import DropdownItem from "@/Components/Dropdown/DropdownItem.vue";
import AccountLabel from "@/Components/Account/AccountLabel.vue"
import ProviderIcon from "@/Components/Account/ProviderIcon.vue";
import Tabs from "@/Components/Navigation/Tabs.vue";
import Tab from "@/Components/Navigation/Tab.vue"
import ConfirmationModal from "@/Components/Modal/ConfirmationModal.vue"
import VerticallyScrollableContent from "@/Components/Surface/VerticallyScrollableContent.vue";
import TertiaryButton from "@/Components/Button/TertiaryButton.vue"
import DangerButton from "@/Components/Button/DangerButton.vue"
import PureButton from "@/Components/Button/PureButton.vue"
import PlusIcon from "@/Icons/PlusMini.vue"
import XIcon from "@/Icons/XMarkMini.vue"

const props = defineProps({
    versions: {
        required: true,
        type: Array
    },
    activeVersion: {
        type: [Number, null],
        default: null,
    },
    accounts: {
        required: true,
        type: Array
    },
    selectedAccounts: {
        required: true,
        type: Array
    }
})

const emit = defineEmits(['add', 'remove', 'select']);

const {editAllowed} = usePost();

// Get selected accounts and those accounts that don't have a version
const availableAccounts = computed(() => {
    return props.accounts.filter((account) => {
        return props.selectedAccounts.includes(account.id) && !props.versions.map(version => version.account_id).includes(account.id);
    })
});

const nameOfLastAvailableAccount = computed(() => {
    if (availableAccounts.value.length === 1) {
        return availableAccounts.value[0].name;
    }

    return null;
});

const {getOriginalVersion} = usePostVersions();

const versionsWithAccountData = computed(() => {
    const defaultVersion = {...getOriginalVersion(props.versions), ...{account: {name: 'Original'}}};

    const versionsBelongsToAccount = props.versions.map((version) => {
        const account = props.accounts.find(account => account.id === version.account_id);

        if (account !== undefined) {
            return {...version, ...{account}}
        }

        return null;
    }).filter((version) => version);

    return [...[defaultVersion], ...versionsBelongsToAccount]
});

// Remove version
const confirmationRemoval = ref(null);

const closeConfirmationRemoval = () => {
    confirmationRemoval.value = null;
}
const remove = () => {
    emit('remove', confirmationRemoval.value.account_id);
    closeConfirmationRemoval();
}
</script>
<template>
  <div>
    <Tabs wrap>
      <div
        v-for="version in versionsWithAccountData"
        :key="version.account_id"
        class="group/version relative mb-xs me-s last:me-0"
      >
        <Tab
          v-tooltip="version.is_original ? nameOfLastAvailableAccount : null"
          :active="activeVersion === version.account_id"
          class="relative me-0! pointer-coarse:pe-l"
          @click="$emit('select', version.account_id)"
        >
          <template v-if="!version.is_original">
            <ProviderIcon :provider="version.account.provider" class="w-4! h-4! me-xs" />
            <span>{{ version.account.name }}</span>
          </template>

          <span v-else>Original</span>
        </Tab>

        <!-- Revealed over the end of the tab, so the tabs keep their width and never shift. The fade
             lets clicks through to the tab; only the button itself catches them. -->
        <div
          v-if="editAllowed && !version.is_original"
          class="pointer-events-none absolute top-0 bottom-1 end-0 flex items-center ps-base pointer-coarse:ps-0 pe-xxs bg-linear-to-l from-surface from-60% to-transparent opacity-0 transition-opacity ease-in-out duration-200 group-hover/version:opacity-100 group-has-[:focus-visible]/version:opacity-100 pointer-coarse:opacity-100"
        >
          <PureButton
            v-tooltip="'Remove version'"
            size="xs"
            destructive-on-hover
            class="px-xxs! pointer-events-none group-hover/version:pointer-events-auto pointer-coarse:pointer-events-auto"
            @click.prevent.stop="confirmationRemoval = version"
          >
            <XIcon class="w-4! h-4!" />
          </PureButton>
        </div>
      </div>

      <div
        v-if="editAllowed && availableAccounts.length > 1"
        class="mb-xs flex items-center border-b-4 border-transparent"
      >
        <Dropdown width-classes="w-64">
          <template #trigger>
            <PureButton v-tooltip="'Create version'" size="xs" class="px-xxs!">
              <PlusIcon />
            </PureButton>
          </template>

          <template #header>
            <span class="text-sm font-medium text-fg-neutral-primary">Create version for</span>
          </template>

          <template #content>
            <VerticallyScrollableContent max-height="xl">
              <template v-for="account in availableAccounts" :key="account.id">
                <DropdownItem as="button" @click="$emit('add', account.id)">
                  <AccountLabel :account="account" />
                </DropdownItem>
              </template>
            </VerticallyScrollableContent>
          </template>
        </Dropdown>
      </div>
    </Tabs>

    <ConfirmationModal
      :show="confirmationRemoval !== null"
      variant="danger"
      @close="closeConfirmationRemoval"
    >
      <template #header>Remove version</template>
      <template #body>
        <span v-if="confirmationRemoval">
          Are you sure you would like to delete version for
          <span class="capitalize">[{{ confirmationRemoval.account.provider }}]</span>
          {{ confirmationRemoval.account.name }}?
        </span>
      </template>
      <template #footer>
        <TertiaryButton @click="closeConfirmationRemoval">Cancel</TertiaryButton>
        <DangerButton @click="remove">Remove</DangerButton>
      </template>
    </ConfirmationModal>
  </div>
</template>
