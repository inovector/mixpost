<script setup>
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import useNotifications from '@/Composables/useNotifications'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import ProviderIcon from '@/Components/Account/ProviderIcon.vue'
import Input from '@/Components/Form/Input.vue'
import Radio from '@/Components/Form/Radio.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import GhostButton from '@/Components/Button/GhostButton.vue'
import Preloader from '@/Components/Util/Preloader.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'
import InstagramIcon from '@/Icons/Instagram.vue'
import LinkedinIcon from '@/Icons/Linkedin.vue'
import TikTokIcon from '@/Icons/TikTok.vue'
import YoutubeIcon from '@/Icons/Youtube.vue'
import GBPIcon from '@/Icons/GBP.vue'
import PinterestIcon from '@/Icons/Pinterest.vue'
import ThreadsIcon from '@/Icons/Threads.vue'
import mastodonLogo from '@img/servers/mastodon.png'
import indiewebLogo from '@img/servers/indieweb.png'
import fosstodonLogo from '@img/servers/fosstodon.png'
import pixelfedLogo from '@img/servers/pixelfed.png'
import blueskyLogo from '@img/servers/bluesky.png'

const props = defineProps({
  show: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['close'])

const page = usePage()

const { notify } = useNotifications()

const catalogue = [
  {
    provider: 'facebook_page',
    name: 'Facebook',
    entity: 'Page',
    service: 'facebook'
  },
  {
    provider: 'mastodon',
    name: 'Mastodon',
    entity: 'Profile',
    createAppRoute: 'mixpost.services.createMastodonApp',
    servers: [
      { host: 'mastodon.social', label: 'mastodon.social', logo: mastodonLogo },
      { host: 'mstdn.social', label: 'mstdn.social', logo: mastodonLogo },
      { host: 'indieweb.social', label: 'indieweb.social', logo: indiewebLogo },
      { host: 'fosstodon.org', label: 'fosstodon.org', logo: fosstodonLogo }
    ]
  },
  {
    provider: 'pixelfed',
    name: 'Pixelfed',
    entity: 'Profile',
    createAppRoute: 'mixpost.services.createPixelfedApp',
    servers: [
      { host: 'pixelfed.social', label: 'pixelfed.social', logo: pixelfedLogo },
      { host: 'gram.social', label: 'gram.social', logo: pixelfedLogo },
      { host: 'pixelfed.art', label: 'pixelfed.art', logo: pixelfedLogo }
    ]
  },
  {
    provider: 'bluesky',
    name: 'Bluesky',
    entity: 'Profile',
    service: 'bluesky',
    // A Bluesky server is entered as a full address, and needs no app of its own.
    customServerUrl: true,
    servers: [{ host: 'bsky.social', label: 'Bluesky', logo: blueskyLogo }]
  },
  {
    provider: 'twitter',
    name: 'X',
    entity: 'Profile',
    service: 'twitter'
  }
]

// The networks only Pro connects, most connected first. Picking one, or the Pro label, opens the
// upgrade modal: this is where someone looks for Instagram and would otherwise find nothing.
const proNetworks = [
  { name: 'Instagram', icon: InstagramIcon, colorClass: 'text-instagram' },
  { name: 'LinkedIn', icon: LinkedinIcon, colorClass: 'text-linkedin' },
  { name: 'TikTok', icon: TikTokIcon, colorClass: 'text-fg-neutral-primary' },
  { name: 'YouTube', icon: YoutubeIcon, colorClass: 'text-youtube' },
  { name: 'Google Business', icon: GBPIcon, colorClass: '' },
  { name: 'Pinterest', icon: PinterestIcon, colorClass: 'text-pinterest' },
  { name: 'Threads', icon: ThreadsIcon, colorClass: 'text-fg-neutral-primary' }
]

const providers = computed(() => {
  return catalogue.filter(item => !item.service || page.props.is_service_active?.[item.service])
})

const selectedProvider = ref(null)
const serverChoice = ref('')
const customServer = ref('')
const isConnecting = ref(false)

const isCustomServer = computed(() => serverChoice.value === 'custom')

// Mastodon and Pixelfed store a bare host name, Bluesky the full address.
const resolvedServer = computed(() => {
  if (!isCustomServer.value) {
    return serverChoice.value
  }

  if (selectedProvider.value?.customServerUrl) {
    return customServer.value.trim()
  }

  return customServer.value
    .trim()
    .replace(/^https?:\/\//i, '')
    .replace(/\/.*$/, '')
})

// An OAuth redirect leaves the page without firing onSuccess/onError, so the flag stays on
// until the browser navigates away, keeping the modal covered for the whole wait.
const stopConnecting = () => {
  isConnecting.value = false
}

const canSubmit = computed(() => Boolean(resolvedServer.value) && !isConnecting.value)

const selectProvider = item => {
  if (item.servers) {
    selectedProvider.value = item
    serverChoice.value = item.servers[0].host

    return
  }

  isConnecting.value = true

  redirectToProvider(item.provider, {})
}

// The errors of starting the authorization, such as a server that cannot be reached, come back as
// validation errors.
const redirectToProvider = (provider, data) => {
  router.post(route('mixpost.accounts.add', { provider }), data, {
    onSuccess: stopConnecting,
    onError: errors => {
      stopConnecting()
      notify('error', Object.values(errors)[0])
    },
    onCancel: stopConnecting
  })
}

const back = () => {
  selectedProvider.value = null
  serverChoice.value = ''
  customServer.value = ''
  isConnecting.value = false
}

// A Mastodon or Pixelfed server needs an application registered on it before the OAuth flow.
const connect = () => {
  if (!canSubmit.value) {
    return
  }

  isConnecting.value = true

  const server = resolvedServer.value
  const provider = selectedProvider.value.provider

  if (!selectedProvider.value.createAppRoute) {
    redirectToProvider(
      provider,
      isCustomServer.value ? { service: 'custom', server } : { service: provider }
    )

    return
  }

  axios
    .post(route(selectedProvider.value.createAppRoute), { server })
    .then(() => {
      redirectToProvider(provider, { server })
    })
    .catch(error => {
      stopConnecting()
      notify('error', error.response?.data?.errors?.server?.[0] || 'The server could not be reached. Try again!')
    })
}

watch(
  () => props.show,
  value => {
    if (!value) {
      back()
    }
  }
)
</script>
<template>
  <DialogModal :show="show" max-width="2xl" :closeable="true" @close="emit('close')">
    <template #header>Connect account</template>

    <template #body>
      <Preloader v-if="isConnecting" size="lg" :opacity="75" :rounded="true" />

      <template v-if="!selectedProvider">
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-s">
          <GhostButton
            v-for="item in providers"
            :key="item.provider"
            class="justify-center px-s! py-s!"
            @click="selectProvider(item)"
          >
            <span class="flex flex-col items-center gap-xxs">
              <span class="[&>svg]:size-8">
                <ProviderIcon :provider="item.provider" />
              </span>
              <span class="mt-xxs text-sm font-medium text-fg-neutral-primary text-center">
                {{ item.name }}
              </span>
              <span class="text-xs font-normal text-fg-neutral-secondary text-center">
                {{ item.entity }}
              </span>
            </span>
          </GhostButton>
        </div>

        <UpgradePro placement="add_account">
          <template #trigger>
            <div class="mt-xs flex items-center gap-xs">
              <span class="text-sm font-medium text-fg-neutral-primary">More networks with Mixpost Pro</span>
              <ProLabel class="cursor-pointer" />
            </div>

            <div class="mt-s grid grid-cols-4 sm:grid-cols-7 gap-xs">
              <span
                v-for="network in proNetworks"
                :key="network.name"
                class="group flex flex-col items-center gap-xxs px-xxs py-s rounded-default cursor-pointer transition-colors ease-in-out duration-200 hover:bg-container-secondary-hover"
              >
                <component
                  :is="network.icon"
                  :class="network.colorClass"
                  class="size-6! opacity-60 grayscale-[40%] transition ease-in-out duration-200 group-hover:opacity-100 group-hover:grayscale-0"
                  aria-hidden="true"
                />
                <span class="text-xs font-medium text-fg-neutral-secondary text-center group-hover:text-fg-neutral-primary">
                  {{ network.name }}
                </span>
              </span>
            </div>
          </template>
        </UpgradePro>
      </template>

      <template v-else>
        <div class="flex items-center gap-s p-s rounded-default bg-container-neutral">
          <span class="[&>svg]:size-8">
            <ProviderIcon :provider="selectedProvider.provider" />
          </span>
          <span class="flex flex-col">
            <span class="text-sm font-semibold">{{ selectedProvider.name }}</span>
            <span class="text-xs text-fg-neutral-secondary">{{ selectedProvider.entity }}</span>
          </span>
        </div>

        <div class="mt-base">
          <div class="text-sm font-medium">Choose your server</div>

          <div class="mt-xs grid grid-cols-1 sm:grid-cols-3 gap-xs">
            <label
              v-for="server in selectedProvider.servers"
              :key="server.host"
              class="grid grid-cols-[7fr_3fr] gap-s p-s rounded-default border cursor-pointer transition ease-in-out duration-200"
              :class="
                serverChoice === server.host
                  ? 'border-primary-500 bg-container-accent'
                  : 'border-border hover:bg-container-neutral'
              "
              @keydown.enter.prevent="serverChoice = server.host"
            >
              <span class="flex flex-col items-start gap-xs">
                <Radio v-model:checked="serverChoice" :value="server.host" />
                <span class="w-full text-sm font-medium text-left truncate">
                  {{ server.label }}
                </span>
              </span>

              <span class="flex items-center justify-center">
                <img :src="server.logo" alt="" class="size-12" />
              </span>
            </label>

            <label
              class="grid grid-cols-[7fr_3fr] gap-s p-s rounded-default border cursor-pointer transition ease-in-out duration-200"
              :class="
                isCustomServer
                  ? 'border-primary-500 bg-container-accent'
                  : 'border-border hover:bg-container-neutral'
              "
              @keydown.enter.prevent="serverChoice = 'custom'"
            >
              <span class="flex flex-col items-start gap-xs">
                <Radio v-model:checked="serverChoice" value="custom" />
                <span class="w-full text-sm font-medium text-left truncate">Custom</span>
              </span>
            </label>
          </div>
        </div>

        <HorizontalGroup v-if="isCustomServer" class="mt-base">
          <template #title>Enter your {{ selectedProvider.name }} server</template>
          <Input
            v-model="customServer"
            :type="selectedProvider.customServerUrl ? 'url' : 'text'"
            :placeholder="selectedProvider.customServerUrl ? 'https://example.com' : 'example.server'"
            :autofocus="true"
            @keyup.enter="connect"
          />
        </HorizontalGroup>

        <div class="mt-base flex justify-between gap-xs">
          <TertiaryButton :disabled="isConnecting" @click="back">Back</TertiaryButton>

          <PrimaryButton :disabled="!canSubmit" :is-loading="isConnecting" @click="connect">
            Next
          </PrimaryButton>
        </div>
      </template>
    </template>
  </DialogModal>
</template>
