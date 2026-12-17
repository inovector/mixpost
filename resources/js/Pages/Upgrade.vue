<script setup>
import AdminLayout from '@/Layouts/Admin.vue'
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Panel from '@/Components/Surface/Panel.vue'
import Badge from '@/Components/DataDisplay/Badge.vue'
import Tabs from '@/Components/Navigation/Tabs.vue'
import Tab from '@/Components/Navigation/Tab.vue'
import ClipboardButton from '@/Components/Util/ClipboardButton.vue'
import ExclamationTriangle from '@/Icons/ExclamationTriangle.vue'
import ArrowTopRightIcon from '@/Icons/ArrowTopRightOnSquareMini.vue'
import { UPSELL_CAMPAIGN, upsellUrl } from '@/Constants/Upsell'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  environment: {
    type: String,
    required: true
  },
  moving: {
    type: Object,
    required: true
  },
  install: {
    type: Object,
    required: true
  },
  bluesky_needs_reconnect: {
    type: Boolean,
    default: false
  }
})

const method = ref(props.environment)

const counts = computed(() => [
  { label: 'Accounts', value: props.moving.accounts },
  { label: 'Posts', value: props.moving.posts },
  { label: 'Media files', value: props.moving.media },
  { label: 'Users', value: props.moving.users },
  { label: 'Services', value: props.moving.services }
])

const licenseUrl = upsellUrl(UPSELL_CAMPAIGN.UPGRADE_PRO, 'upgrade_page')

// Pro goes into a folder next to Lite, so Lite stays as it is until the server points to Pro.
const liteFolder = computed(() => props.install.base_path)
const parentFolder = computed(() => liteFolder.value.replace(/\/[^/]*$/, '') || '/')
const proFolder = computed(() => `${parentFolder.value.replace(/\/$/, '')}/mixpost-pro`)
const database = computed(() => props.install.database || 'your_database')

const dockerSteps = [
  {
    title: 'Back up the database',
    code: `docker compose exec mysql sh -c 'mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > mixpost-lite-backup.sql`
  },
  {
    title: 'Switch the image',
    text: 'In docker-compose.yml, replace the inovector/mixpost image with the Pro one. Keep the volumes and the mysql service as they are.',
    code: 'image: inovector/mixpost-pro-team'
  },
  {
    title: 'Add your license key',
    text: 'Add it to the .env file. Keep APP_KEY, APP_URL and the DB_ values as they are: APP_KEY unlocks your connected accounts.',
    code: 'LICENSE_KEY=your-license-key'
  },
  {
    title: 'Start Mixpost Pro',
    text: 'On start, Mixpost Pro finds your Lite data and moves it into a workspace. Sign in with your usual email and password.',
    code: 'docker compose pull && docker compose up -d'
  },
  {
    title: 'Delete the Lite backup',
    text: 'The upgrade keeps a copy of the Lite tables. Once everything works, delete it.',
    code: 'docker compose exec mixpost php artisan mixpost:upgrade-from-lite --drop-backup'
  }
]

const manualSteps = computed(() => [
  {
    title: 'Back up the database',
    code: `mysqldump -u your_db_user -p ${database.value} > mixpost-lite-backup.sql`
  },
  {
    title: 'Install Mixpost Pro next to Lite',
    text: 'When Composer asks for credentials, enter the email of your mixpost.app account and your license key.',
    code: `cd ${parentFolder.value} && composer create-project inovector/mixpost-pro-team-app mixpost-pro`
  },
  {
    title: 'Bring over your keys and media',
    text: props.install.media_on_local_disk
      ? 'Copy APP_KEY, APP_URL and the DB_ and REDIS_ values from the Lite .env into the new one, then copy the media files. Keep APP_KEY exactly: it unlocks your connected accounts.'
      : 'Copy APP_KEY, APP_URL and the DB_, REDIS_ and storage values from the Lite .env into the new one. Keep APP_KEY exactly: it unlocks your connected accounts.',
    code: props.install.media_on_local_disk
      ? `cp -R ${liteFolder.value}/storage/app/. ${proFolder.value}/storage/app/`
      : null
  },
  {
    title: 'Move the data into Pro',
    text: 'This keeps the Lite tables as a backup, creates the Pro tables and copies your data into a workspace.',
    code: `cd ${proFolder.value} && php artisan mixpost:upgrade-from-lite && php artisan migrate && php artisan storage:link && php artisan optimize`
  },
  {
    title: 'Point the server to Mixpost Pro',
    text: `Set the web server's document root to ${proFolder.value}/public, change the paths of Horizon in Supervisor and of the cron job to ${proFolder.value}, then restart Horizon. To go back, point them to Lite again and restore the backup.`
  },
  {
    title: 'Delete the Lite backup',
    text: 'Once everything works, delete the copy of the Lite tables. You can remove the Lite folder too.',
    code: `cd ${proFolder.value} && php artisan mixpost:upgrade-from-lite --drop-backup`
  }
])

const steps = computed(() => (method.value === 'docker' ? dockerSteps : manualSteps.value))
</script>
<template>
  <Head title="Upgrade to Pro" />

  <PageHeader title="Upgrade to Pro" />

  <div class="w-full mx-auto row-px row-py flex flex-col gap-base">
    <Panel>
      <template #title>Move this install to Mixpost Pro</template>
      <template #description>
        Your accounts stay connected, and your posts, media, tags and settings come with you.
        Analytics are imported again from each network.
      </template>

      <dl class="grid grid-cols-2 sm:grid-cols-5 gap-s">
        <div
          v-for="count in counts"
          :key="count.label"
          class="rounded-default border border-border p-s"
        >
          <dt class="text-xs text-fg-neutral-secondary">{{ count.label }}</dt>
          <dd class="mt-xxs text-xl font-semibold tabular-nums">{{ count.value }}</dd>
        </div>
      </dl>

      <p class="mt-base text-sm text-fg-neutral-secondary">
        No license yet?
        <a
          :href="licenseUrl"
          target="_blank"
          rel="noopener"
          class="inline-flex items-center gap-xxs font-medium link-primary"
        >
          Get Mixpost Pro
          <ArrowTopRightIcon class="size-4!" />
        </a>
      </p>
    </Panel>

    <div
      v-if="bluesky_needs_reconnect"
      role="status"
      class="flex items-start gap-s rounded-default border border-border bg-surface p-base text-sm"
    >
      <ExclamationTriangle class="size-5! shrink-0 text-fg-warning" />
      <p>
        <span class="font-medium">Your Bluesky accounts will need to reconnect after the upgrade.</span>
        Mixpost Pro serves the Bluesky sign-in details from the root of your domain, outside
        MIXPOST_CORE_PATH and MIXPOST_CALLBACK_PATH. After the upgrade, open Accounts and choose
        Re-authenticate on each Bluesky account.
      </p>
    </div>

    <Panel :with-padding="false">
      <template #title>Steps</template>
      <template #description>Pick how this install runs.</template>

      <div class="px-base">
        <Tabs>
          <Tab
            v-for="option in [
              { key: 'docker', label: 'Docker' },
              { key: 'manual', label: 'Manual (PHP)' }
            ]"
            :key="option.key"
            :active="method === option.key"
            :aria-selected="method === option.key ? 'true' : 'false'"
            @click="method = option.key"
          >
            <span class="inline-flex items-center gap-xs">
              {{ option.label }}
              <Badge v-if="environment === option.key" variant="success">This install</Badge>
            </span>
          </Tab>
        </Tabs>
      </div>

      <ol class="flex flex-col gap-base p-base">
        <li v-for="(step, index) in steps" :key="step.title" class="flex gap-s">
          <span
            class="shrink-0 size-6 flex items-center justify-center rounded-full bg-container-neutral-strong text-xs font-semibold tabular-nums"
            >{{ index + 1 }}</span
          >

          <div class="min-w-0 flex-1">
            <p class="font-medium text-sm">{{ step.title }}</p>
            <p v-if="step.text" class="mt-xxs text-sm text-fg-neutral-secondary text-pretty">
              {{ step.text }}
            </p>

            <div
              v-if="step.code"
              class="mt-xs flex items-start gap-xs rounded-default border border-border bg-container-neutral p-xs"
            >
              <code class="min-w-0 flex-1 px-xxs py-xxs font-mono text-xs break-all">{{
                step.code
              }}</code>
              <ClipboardButton
                component="PureButton"
                component-size="xs"
                :copy-text="step.code"
                :show-text="false"
                aria-label="Copy the command"
              />
            </div>
          </div>
        </li>
      </ol>
    </Panel>
  </div>
</template>
