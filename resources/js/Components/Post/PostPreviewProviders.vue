<script setup>
import {computed} from "vue";
import usePostVersions from "@/Composables/usePostVersions";
import PostPreviewTwitter from "@/Components/PostPreview/PostPreviewTwitter.vue"
import PostPreviewFacebook from "@/Components/PostPreview/PostPreviewFacebook.vue"
import PostPreviewMastodon from "@/Components/PostPreview/PostPreviewMastodon.vue"
import PostPreviewPixelfed from "@/Components/PostPreview/PostPreviewPixelfed.vue"
import PostPreviewBluesky from "@/Components/PostPreview/PostPreviewBluesky.vue"
import Panel from "@/Components/Surface/Panel.vue";
import Alert from "@/Components/Util/Alert.vue";
import AccountProviderBadge from "@/Components/Account/AccountProviderBadge.vue";

const props = defineProps({
    accounts: {
        required: true,
        type: Array,
    },
    versions: {
        required: true,
        type: Array,
    }
});

const {getOriginalVersion, getAccountVersion} = usePostVersions();

const defaultVersion = computed(() => {
    return getOriginalVersion(props.versions);
});

const previews = computed(() => {
    return props.accounts.map((account) => {
        const accountVersion = getAccountVersion(props.versions, account.id);

        return {
            account,
            content: accountVersion ? accountVersion.content : defaultVersion.value.content,
            providerComponent: {
                'twitter': PostPreviewTwitter,
                'facebook_page': PostPreviewFacebook,
                'facebook_group': PostPreviewFacebook,
                'mastodon': PostPreviewMastodon,
                'pixelfed': PostPreviewPixelfed,
                'bluesky': PostPreviewBluesky
            }[account.provider]
        }
    });
})

const hasErrors = (errors) => {
    if (errors && Array.isArray(errors)) {
        return errors.length > 0;
    }

    return errors && typeof errors === 'object';
}
</script>
<template>
  <div>
    <template v-if="accounts.length">
      <template v-for="preview in previews" :key="preview.account.id">
        <Alert
          v-if="hasErrors(preview.account.errors)"
          variant="error"
          :closeable="false"
          class="mb-xs"
        >
          <div class="overflow-x-auto">
            <div class="hyphens-none">{{ preview.account.errors }}</div>
          </div>
        </Alert>

        <div class="mb-m last:mb-0 relative">
          <component
            :is="preview.providerComponent"
            :name="preview.account.name"
            :username="preview.account.username"
            :image="preview.account.image"
            :content="preview.content"
            :options="preview.options"
          />

          <AccountProviderBadge
            :provider="preview.account.provider"
            :external-url="preview.account.external_url"
          />
        </div>
      </template>
    </template>
    <template v-else>
      <div>
        <div>Hi 👋</div>
        <div>Select an account and start writing your post in the left panel to start.</div>
      </div>
      <Panel class="mt-base">
        <div class="flex items-start">
          <div class="mr-s">
            <span
              class="inline-flex justify-center items-center shrink-0 w-9 h-9 rounded-full bg-container-neutral-strong"
            ></span>
          </div>
          <div class="w-full">
            <div class="flex items-center">
              <div class="mr-xs bg-container-neutral-strong w-2/12 h-4"></div>
              <div class="bg-container-neutral-strong w-3/12 h-4"></div>
            </div>
            <div class="mt-s">
              <div class="bg-container-neutral-strong w-3/4 h-4"></div>
              <div class="bg-container-neutral-strong w-full h-4 mt-xs"></div>
              <div class="bg-container-neutral-strong w-2/5 h-4 mt-xs"></div>
            </div>
          </div>
        </div>
      </Panel>
    </template>
  </div>
</template>
