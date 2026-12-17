<script setup>
import AdminLayout from '@/Layouts/Admin.vue'
import { computed, onMounted, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SidebarContent from '@/Layouts/Child/SidebarContent.vue'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Panel from '@/Components/Surface/Panel.vue'
import MenuGroupHeader from '@/Components/Sidebar/MenuGroupHeader.vue'
import MenuGroupBody from '@/Components/Sidebar/MenuGroupBody.vue'
import MenuItem from '@/Components/Sidebar/MenuItem.vue'
import Alert from '@/Components/Util/Alert.vue'
import Textarea from '@/Components/Form/Textarea.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import NoResult from '@/Components/Util/NoResult.vue'
import Document from '@/Icons/Document.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  logs: {
    required: true,
    type: Array
  }
})

const pageTitle = 'System Logs'

const activeLog = ref(null)

onMounted(() => {
  if (props.logs.length) {
    activeLog.value = props.logs[0].name
  }
})

const activeLogItem = computed(() => {
  const find = props.logs.find(log => log.name === activeLog.value)

  if (!find) {
    return false
  }

  return find
})

const clear = () => {
  router.delete(route('mixpost.system.logs.clear'), {
    data: {
      filename: activeLogItem.value.name
    }
  })
}
</script>
<template>
  <Head :title="pageTitle" />

  <PageHeader :title="pageTitle" />

  <SidebarContent>
    <template #sidebarHeader>
      <MenuGroupHeader>Logs</MenuGroupHeader>
    </template>

    <template #sidebar>
      <MenuGroupBody>
        <MenuItem
          v-for="log in logs"
          :key="log.name"
          :active="activeLog === log.name"
          @click="activeLog = log.name"
        >
          <template #icon>
            <Document />
          </template>
          <span :title="log.name" class="block truncate">{{ log.name }}</span>
        </MenuItem>
      </MenuGroupBody>

      <p v-if="!logs.length" class="px-xs text-sm text-fg-neutral-secondary">The list is empty.</p>
    </template>

    <div class="min-h-full flex flex-col">
      <div
        class="shrink-0 sticky top-0 z-10 -mx-base -mt-base px-base h-nav flex items-center justify-between gap-s bg-container-neutral-solid border-b border-border inset-shadow-highlight"
      >
        <span class="min-w-0 truncate font-medium">{{ activeLogItem?.name }}</span>

        <div v-if="activeLogItem" class="shrink-0 flex items-center gap-s">
          <a
            :href="route('mixpost.system.logs.download', { filename: activeLogItem.name })"
            target="_blank"
          >
            <PrimaryButton size="sm">Download</PrimaryButton>
          </a>

          <DangerButton size="sm" @click="clear">Clean up</DangerButton>
        </div>
      </div>

      <div class="grow mt-base">
        <Panel>
          <template v-if="activeLogItem">
            <Alert v-if="activeLogItem.error" :closeable="false" variant="warning" class="mb-m">
              {{ activeLogItem.error }}
            </Alert>

            <Textarea :value="activeLogItem.contents" class="h-[60vh] font-mono text-xs" readonly />
          </template>

          <NoResult v-else>There are no logs.</NoResult>
        </Panel>
      </div>
    </div>
  </SidebarContent>
</template>
