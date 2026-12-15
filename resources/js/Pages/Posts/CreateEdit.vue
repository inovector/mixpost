<script setup>
import {computed, provide, reactive, ref, watch} from "vue";
import {Head, useForm} from '@inertiajs/vue3';
import {router} from "@inertiajs/vue3";
import {cloneDeep, debounce} from "lodash";
import useMounted from "@/Composables/useMounted";
import usePost from "@/Composables/usePost";
import usePostVersions from "@/Composables/usePostVersions";
import useNotifications from "@/Composables/useNotifications";
import PageHeader from "@/Components/DataDisplay/PageHeader.vue";
import PostForm from "@/Components/Post/PostForm.vue";
import PostActions from "@/Components/Post/PostActions.vue";
import PostPreviewProviders from "@/Components/Post/PostPreviewProviders.vue"
import PostDeliveryList from "@/Components/Post/PostDeliveryList.vue"
import PaperAirplaneIcon from "@/Icons/PaperAirplane.vue"
import TertiaryButton from "@/Components/Button/TertiaryButton.vue"
import StatusDot from "@/Components/DataDisplay/StatusDot.vue"
import PostTags from "@/Components/Post/PostTags.vue"
import TagIcon from "@/Icons/Tag.vue"
import PostStatus from "@/Components/Post/PostStatus.vue";
import Alert from "@/Components/Util/Alert.vue";
import PostErrors from "@/Components/Post/PostErrors.vue";
import EyeIcon from "@/Icons/Eye.vue"
import PostActivity from "../../Components/PostActivity/PostActivity.vue";
import Tabs from "../../Components/Navigation/Tabs.vue";
import Tab from "../../Components/Navigation/Tab.vue";
import SidebarIcon from "@/Icons/Sidebar.vue";
import ChatBubbleLeftRight from "../../Icons/ChatBubbleLeftRight.vue";
import ProLabel from "../../Components/Pro/ProLabel.vue";

const props = defineProps(['post', 'schedule_at', 'accounts', 'prefill']);

const post = props.post ? cloneDeep(props.post) : null;

const context = reactive({
    errors: {},
});

provide('postCtx', context);

const {isMounted} = useMounted();
const showPreview = ref(false);
const isLoading = ref(false);
const triedToSave = ref(false);
const hasError = ref(false);

// Once an account has gone out (or failed to), how it went matters more than the preview.
const hasSettledAccounts = computed(() => {
    if (!props.post) {
        return false;
    }

    return props.post.accounts.some(account => account.external_url || (account.errors && Object.keys(account.errors).length));
});

const hasFailedAccounts = computed(() => {
    if (!props.post) {
        return false;
    }

    return props.post.accounts.some(account => !account.external_url && account.errors && Object.keys(account.errors).length);
});

const tab = ref(hasSettledAccounts.value ? 'delivery' : 'preview');

const setTab = (id) => {
    tab.value = id;
    sectionScrollProgress.value = 0;
}

const tabTitles = {
    delivery: 'Delivery',
    preview: 'Preview',
    tags: 'Labels',
    activity: 'Activity',
};

// The section blurs under its title as it scrolls away, the same way the settings sidebar does.
const SECTION_FADE_HEIGHT = 40;

const sectionScrollProgress = ref(0);

const onSectionScroll = (event) => {
    sectionScrollProgress.value = Math.min(event.target.scrollTop / SECTION_FADE_HEIGHT, 1);
}

const {isInHistory, isScheduleProcessing, editAllowed} = usePost();
const {versionObject} = usePostVersions();
const {notify} = useNotifications();

const form = useForm({
    accounts: post ? post.accounts.map(account => account.id) : [],
    versions: post ? post.versions : [versionObject(0, true, props.prefill.body)],
    tags: post ? post.tags : [],
    date: post ? post.scheduled_at.date : props.schedule_at.date,
    time: post ? post.scheduled_at.time : props.schedule_at.time,
});

const postAccounts = computed(() => {
    if (isInHistory.value) {
        return props.post.accounts;
    }

    return props.accounts.filter(account => form.accounts.includes(account.id));
});

// The post prop only moves on a reload, while the selection is saved in the background, so the
// delivery list follows the form and an account keeps whatever the server knows about it.
const deliveryItem = computed(() => {
    const delivered = new Map(props.post.accounts.map(account => [account.id, account]));

    return {
        ...props.post,
        accounts: postAccounts.value.map(account => delivered.get(account.id) || account),
    };
});

// Bring the delivery forward the moment publishing starts instead of leaving it behind the preview.
watch(isScheduleProcessing, (publishing) => {
    if (publishing) {
        setTab('delivery');
    }
});

const store = (data) => {
    router.post(route('mixpost.posts.store'), data, {
        onSuccess() {
            triedToSave.value = true;
            // After redirect to the edit mode, it's necessary to track the tag changes
            watchTags();
        }
    });
}

const update = (data) => {
    isLoading.value = true;

    axios.put(route('mixpost.posts.update', {post: props.post.id}), data)
        .then(() => {
            hasError.value = false;
        }).catch((error) => {
        if (error.response.status !== 422) {
            notify('error', error.response.data.message);
            hasError.value = true;
            return;
        }

        const validationErrors = error.response.data.errors;

        const mustRefreshPage = validationErrors.hasOwnProperty('in_history') || validationErrors.hasOwnProperty('publishing');

        if (!mustRefreshPage) {
            notify('error', validationErrors);
            hasError.value = true;
        }

        if (mustRefreshPage) {
            router.visit(route('mixpost.posts.edit', {post: props.post.id}));
        }
    }).finally(() => {
        triedToSave.value = true;
        isLoading.value = false;
    });
}

const save = () => {
    const data = {
        accounts: form.accounts.slice(0),
        versions: form.versions.map((version) => {
            return {
                account_id: version.account_id,
                is_original: version.is_original,
                content: version.content.map((item) => {
                    return {
                        body: item.body,
                        media: item.media.map(itemMedia => itemMedia.id)
                    }
                })
            }
        }),
        tags: form.tags.map(tag => tag.id),
        date: form.date,
        time: form.time
    }

    if (!props.post) {
        store(data);
    }

    if (props.post) {
        update(data);
    }
}

const watchTags = () => {
    watch(() => props.post.tags, (val) => {
        form.tags = val;
    })
}

// PostTags component deal directly with tag itself, such as renaming & changing the color,
// in this case, it's necessary to track the 'post.tags' props and update them.
// This if statement will only work in edit mode and when the page is loaded directly.
if (props.post) {
    watchTags();
}

watch(form, debounce(() => {
    if (editAllowed.value) {
        save();
    }
}, 300))
</script>
<template>
  <Head title="Your post" />

  <div class="flex flex-col grow h-full overflow-y-auto">
    <div class="flex flex-row h-full overflow-y-auto">
      <div class="w-full h-full flex flex-col overflow-x-hidden overflow-y-auto">
        <div class="flex flex-col h-full">
          <PostErrors />

          <div class="grow min-h-0 overflow-y-auto">
            <PageHeader title="Your post">
              <template #afterTitle>
                <div v-if="$page.props.post" class="flex items-center">
                  <PostStatus :value="$page.props.post.status" />
                  <div
                    class="flex items-center text-sm font-medium"
                    :class="{ 'ml-s': triedToSave || hasError }"
                  >
                    <StatusDot
                      :variant="hasError ? 'error' : 'success'"
                      :class="{ hidden: !triedToSave, 'animate-ping': isLoading }"
                      class="mr-xxs"
                    />
                    <div v-if="!hasError && triedToSave">Saved</div>
                    <div v-if="hasError">Error on saving</div>
                  </div>
                </div>
              </template>
            </PageHeader>

            <div class="w-full m-container mx-auto row-px row-py">
              <Alert v-if="isInHistory" :closeable="false" class="mb-base">
                Posts in history cannot be edited.
              </Alert>

              <Alert v-if="isScheduleProcessing" :closeable="false" variant="warning" class="mb-base">
                This post is being published, check back shortly!
              </Alert>

              <PostForm :form="form" :accounts="$page.props.accounts" />
            </div>
          </div>

          <PostActions :form="form" class="shrink-0" />
        </div>
      </div>
      <div
        :class="{
          'translate-x-0': showPreview,
          'translate-x-full lg:translate-x-0': !showPreview
        }"
        class="fixed lg:relative w-full lg:w-[490px] lg:max-w-[50%] lg:shrink-0 h-full overflow-hidden flex flex-col border-l border-border bg-surface transition-transform ease-in-out duration-200"
      >
        <Teleport v-if="isMounted && form.accounts.length" to="#navRightButton">
          <TertiaryButton
            aria-label="Preview"
            :aria-pressed="showPreview"
            size="sm"
            class="lg:hidden"
            @click="showPreview = !showPreview"
          >
            <template #icon>
              <SidebarIcon />
            </template>
          </TertiaryButton>
        </Teleport>

        <div class="flex flex-row h-full min-h-0">
          <div class="shrink-0 flex flex-col px-m py-s">
            <Tabs vertical>
              <Tab
                v-tooltip="'Delivery'"
                :active="tab === 'delivery'"
                :disabled="$page.props.post === null"
                @click="setTab('delivery')"
              >
                <template #icon>
                  <span class="relative inline-flex">
                    <PaperAirplaneIcon />
                    <span
                      v-if="hasFailedAccounts"
                      class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-fg-error"
                    />
                  </span>
                </template>
              </Tab>
              <Tab v-tooltip="'Preview'" :active="tab === 'preview'" @click="setTab('preview')">
                <template #icon>
                  <EyeIcon />
                </template>
              </Tab>
              <Tab v-tooltip="'Labels'" :active="tab === 'tags'" @click="setTab('tags')">
                <template #icon>
                  <TagIcon />
                </template>
              </Tab>
              <Tab
                v-tooltip="'Activity'"
                :active="tab === 'activity'"
                class="relative"
                @click="setTab('activity')"
              >
                <template #icon>
                  <span class="relative inline-flex">
                    <ChatBubbleLeftRight />
                    <ProLabel
                      :with-title="false"
                      padding-class="p-px"
                      class="absolute! -top-1.5 -right-2"
                    />
                  </span>
                </template>
              </Tab>
            </Tabs>
          </div>

          <div class="grow min-w-0 flex flex-col min-h-0">
            <div class="shrink-0 px-m pt-m pl-0 flex items-start justify-between gap-s">
              <div
                class="inline-flex items-center gap-xs text-xs leading-5 font-medium text-fg-neutral-secondary"
              >
                {{ tabTitles[tab] }}
                <ProLabel v-if="tab === 'activity'" />
              </div>
            </div>

            <div
              class="relative grow min-h-0 flex flex-col"
              :style="{ '--scroll-progress': sectionScrollProgress }"
              @scroll.capture="onSectionScroll"
            >
              <div
                class="pointer-events-none absolute inset-x-0 top-0 z-10 h-l scroll-blur-fade-b"
              />

              <div class="grow min-h-0 flex flex-col overflow-y-auto scroll-fade-t">
                <template v-if="tab === 'delivery' && $page.props.post !== null">
                  <PostDeliveryList :item="deliveryItem" class="p-m pl-0" />
                </template>

                <template v-if="tab === 'preview'">
                  <PostPreviewProviders
                    :accounts="postAccounts"
                    :versions="form.versions"
                    class="p-m pl-0"
                  />
                </template>

                <template v-if="tab === 'tags'">
                  <PostTags :items="form.tags" class="p-m pl-0" @update="form.tags = $event" />
                </template>

                <template v-if="tab === 'activity'">
                  <PostActivity :post="$page.props.post" class="pb-m" />
                </template>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
