<script setup>
import {onMounted, onUnmounted, ref, watch} from "vue";
import {Head} from '@inertiajs/vue3';
import {router} from "@inertiajs/vue3";
import emitter from "@/Services/emitter";
import useNotifications from "@/Composables/useNotifications";
import {cloneDeep, pickBy, throttle} from "lodash";
import useSelectable from "@/Composables/useSelectable";
import PageHeader from '@/Components/DataDisplay/PageHeader.vue';
import PostsFilter from '@/Components/Post/PostsFilter.vue';
import Tabs from "@/Components/Navigation/Tabs.vue"
import Tab from "@/Components/Navigation/Tab.vue"
import Checkbox from "@/Components/Form/Checkbox.vue";
import TertiaryButton from "@/Components/Button/TertiaryButton.vue";
import PureDangerButton from "@/Components/Button/PureDangerButton.vue";
import DangerButton from "@/Components/Button/DangerButton.vue"
import PostItem from "@/Components/Post/PostItem.vue";
import SelectableBar from "@/Components/DataDisplay/SelectableBar.vue";
import ConfirmationModal from "@/Components/Modal/ConfirmationModal.vue";
import Pagination from "@/Components/Navigation/Pagination.vue";
import NoResult from "@/Components/Util/NoResult.vue";
import TrashIcon from "@/Icons/TrashMini.vue";

const props = defineProps({
    filter: {
        type: Object,
        default: {}
    },
    posts: {
        type: Object,
    },
    has_failed_posts: {
        type: Boolean,
        default: false
    }
});

const filter = ref({
    keyword: props.filter.keyword,
    status: props.filter.status,
    tags: props.filter.tags,
    accounts: props.filter.accounts
})

const {
    selectedRecords,
    putPageRecords,
    toggleSelectRecordsOnPage,
    deselectRecord,
    deselectAllRecords
} = useSelectable();

const itemsId = () => {
    return props.posts.data.map(item => item.id);
}

onMounted(() => {
    putPageRecords(itemsId());

    emitter.on('postDelete', id => {
        deselectRecord(id);
    });
});

onUnmounted(() => {
    emitter.off('postDelete');
})

watch(() => cloneDeep(filter.value), throttle(() => {
    router.get(route('mixpost.posts.index'), pickBy(filter.value), {
        preserveState: true,
        only: ['posts', 'filter']
    });
}, 300))

watch(() => props.posts.data, () => {
    putPageRecords(itemsId());
})

// The head lifts off the rows once they start scrolling under it.
const isListScrolled = ref(false);

const onListScroll = (event) => {
    isListScrolled.value = event.target.scrollTop > 0;
}

const {notify} = useNotifications();
const confirmationDeletion = ref(false);

const openPost = item => {
  router.visit(route('mixpost.posts.edit', { post: item.id }))
}

const deletePosts = () => {
    router.delete(route('mixpost.posts.multipleDelete'), {
        data: {
            posts: selectedRecords.value,
            status: filter.value.status
        },
        onSuccess() {
            deselectAllRecords();
            notify('success', 'Selected posts deleted')
        },
        onFinish() {
            confirmationDeletion.value = false;
        }
    });
}
</script>
<template>
  <Head title="Posts" />

  <div class="flex flex-col flex-1 min-h-0">
    <PageHeader title="Posts" />

    <div
      class="relative shrink-0 px-base h-nav flex items-center justify-between gap-s bg-container-neutral border-b border-border inset-shadow-highlight"
    >
      <div class="min-w-0 self-stretch flex items-center">
        <Tabs class="h-full">
          <Tab :active="!$page.props.filter.status" @click="filter.status = null">All</Tab>
          <Tab :active="$page.props.filter.status === 'draft'" @click="filter.status = 'draft'">
            Drafts
          </Tab>
          <Tab
            :active="$page.props.filter.status === 'scheduled'"
            @click="filter.status = 'scheduled'"
          >
            Scheduled
          </Tab>
          <Tab
            :active="$page.props.filter.status === 'published'"
            @click="filter.status = 'published'"
          >
            Published
          </Tab>
          <template v-if="has_failed_posts">
            <Tab
              :active="$page.props.filter.status === 'failed'"
              class="text-fg-error"
              @click="filter.status = 'failed'"
              >Failed
            </Tab>
          </template>
        </Tabs>
      </div>

      <PostsFilter v-model="filter" class="shrink-0" />
    </div>

    <SelectableBar :count="selectedRecords.length" @close="deselectAllRecords">
      <PureDangerButton v-tooltip="'Delete'" @click="confirmationDeletion = true">
        <TrashIcon />
      </PureDangerButton>
    </SelectableBar>

    <!-- Edge to edge and bounded to the viewport, so it owns the scroll on both axes: the head
         stays pinned and the horizontal scrollbar stays on screen instead of waiting at the far
         end of the list. -->
    <div class="flex-1 min-h-0 overflow-auto bg-canvas" @scroll="onListScroll">
      <template v-if="posts.meta.total">
        <!-- Every width here mirrors PostItem: that is what keeps the titles over their columns
             and the frozen cells over one another. -->
        <div
          class="group/head sticky top-0 z-20 w-max min-w-full flex items-stretch bg-container-neutral-solid border-b border-border inset-shadow-highlight text-xs font-medium transition-shadow ease-in-out duration-200"
          :class="{ 'shadow-card': isListScrolled }"
        >
          <div
            class="md:sticky start-0 z-10 grow shrink-0 w-screen md:w-[37rem] lg:w-[43rem] md:max-w-[min(70%,51rem)] flex items-center gap-s ps-base pe-l py-s bg-container-neutral-solid inset-shadow-highlight"
          >
            <div
              class="shrink-0 transition-opacity ease-in-out duration-200 group-hover/head:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100"
              :class="selectedRecords.length ? 'opacity-100' : 'opacity-0'"
            >
              <Checkbox v-model:checked="toggleSelectRecordsOnPage" />
            </div>

            <span class="shrink-0 w-36 me-s sm:me-[2.25rem] truncate">Status</span>

            <span class="truncate">Content</span>
          </div>

          <div class="shrink-0 w-24 flex items-center pe-l py-s">
            <span class="truncate">Media</span>
          </div>

          <div class="shrink-0 w-[15rem] flex items-center pe-l py-s">
            <span class="truncate">Accounts</span>
          </div>

          <div class="shrink-0 w-[17rem] flex items-center pe-l py-s">
            <span class="truncate">Labels</span>
          </div>

          <div
            class="md:sticky end-0 z-10 ms-auto shrink-0 w-14 pe-base py-s bg-container-neutral-solid inset-shadow-highlight"
          />
        </div>

        <ul role="list" class="divide-y divide-border">
          <template v-for="item in posts.data" :key="item.id">
            <PostItem
              :item="item"
              :filter="posts.filter"
              @open="openPost(item)"
              @on-delete="() => deselectRecord(item.id)"
            >
              <template #checkbox>
                <Checkbox v-model:checked="selectedRecords" :value="item.id" />
              </template>
            </PostItem>
          </template>
        </ul>

        <!-- Paging belongs at the end of the page it pages, not pinned to the bottom of the
             screen. It only sticks to the start edge, so scrolling the columns sideways cannot
             carry it out of view. -->
        <div
          v-if="posts.meta.links.length > 3"
          class="sticky start-0 w-full px-base h-nav flex items-center justify-center bg-container-neutral-solid border-t border-border inset-shadow-highlight"
        >
          <Pagination
            :meta="posts.meta"
            :links="posts.links"
            class="p-0! border-0! bg-transparent!"
          />
        </div>
      </template>

      <NoResult v-if="!posts.meta.total" :with-padding="true">No posts found.</NoResult>
    </div>
  </div>

  <ConfirmationModal
    :show="confirmationDeletion"
    variant="danger"
    @close="confirmationDeletion = false"
  >
    <template #header>Delete posts</template>
    <template #body>Are you sure you want to delete selected posts?</template>
    <template #footer>
      <TertiaryButton @click="confirmationDeletion = false">Cancel</TertiaryButton>
      <DangerButton @click="deletePosts">Delete</DangerButton>
    </template>
  </ConfirmationModal>
</template>
