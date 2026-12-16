<script setup>
import {computed, onMounted, ref, watch} from "vue";
import {capitalize, clone, cloneDeep} from "lodash";
import usePost from "@/Composables/usePost";
import usePostVersions from "@/Composables/usePostVersions";
import useEditor from "@/Composables/useEditor";
import Editor from "@/Components/Package/Editor.vue";
import EmojiPicker from '@/Components/Package/EmojiPicker.vue'
import AccountPicker from "@/Components/Account/AccountPicker.vue"
import PostVersionsTab from "@/Components/Post/PostVersionsTab.vue"
import PostMedia from "@/Components/Post/PostMedia.vue"
import PostCharacterCount from "@/Components/Post/PostCharacterCount.vue"
import Flex from "../Layout/Flex.vue";
import Plus from "../../Icons/PlusCircleMini.vue";
import Hashtag from "../../Icons/HashtagMini.vue";
import Variable from "../../Icons/VariableMini.vue";
import RectangleGroup from "../../Icons/RectangleStackMini.vue";
import ProEditorButton from "../Pro/ProEditorButton.vue";
import PostContentValidator from "./PostContentValidator.vue";
import Sparkles from "../../Icons/SparklesMini.vue";

const props = defineProps({
    form: {
        required: true,
        type: Object
    },
    accounts: {
        required: true,
        type: Array
    },
});

const {editAllowed} = usePost();

/**
 * Account
 */
const selectedAccounts = computed(() => {
    return props.accounts.filter(function (account) {
        return isAccountSelected(account);
    })
});

const providersWithDisabledSimultaneousPosting = computed(() => {
    return selectedAccounts.value.filter((account) => {
        return !account.post_configs.simultaneous_posting;
    }).map((account) => {
        return account.provider;
    });
});

const isAccountSelected = (account) => {
    return props.form.accounts.includes(account.id);
}

const isAccountUnselectable = (account) => {
    return !isAccountSelected(account) && providersWithDisabledSimultaneousPosting.value.includes(account.provider);
}

const isAccountSelectable = (account) => !isAccountUnselectable(account);

const accountUnselectableReason = (account) => {
    if (!isAccountUnselectable(account)) {
        return '';
    }

    return `${capitalize(account.provider)} does not allow simultaneous posting of identical content to multiple accounts.`;
}

const applyAccountSelection = (accounts) => {
    if (!editAllowed.value) {
        return;
    }

    props.form.accounts = accounts;
}

/**
 * Post content versions & Editor
 */
const {
    versionObject,
    getOriginalVersion,
    getAccountVersion,
    getIndexAccountVersion
} = usePostVersions();

const activeVersion = ref(0);

const resetActiveVersion = () => {
    activeVersion.value = 0;
}

const content = computed(() => {
    return getAccountVersion(props.form.versions, activeVersion.value).content;
})

const updateContent = (contentIndex, key, value) => {
    const versionIndex = getIndexAccountVersion(props.form.versions, activeVersion.value);

    props.form.versions[versionIndex].content[contentIndex][key] = value;
}

const addVersion = (accountId) => {
    let newVersion = versionObject(accountId);

    // Copy content from the default version to the new version
    const originalVersion = getOriginalVersion(props.form.versions);

    newVersion.content = cloneDeep(originalVersion.content);
    newVersion.options = cloneDeep(originalVersion.options);

    props.form.versions.push(newVersion);

    // Set added version as active version
    activeVersion.value = accountId;
}

const removeVersion = (accountId) => {
    if (!accountId) {
        return;
    }

    const versionIndex = getIndexAccountVersion(props.form.versions, accountId);

    if (versionIndex < 0) {
        return;
    }

    props.form.versions.splice(versionIndex, 1);
    resetActiveVersion();
}

const setupVersions = () => {
    // If an account was deselected, we're make sure to change the active version to the default version
    const isAccountSelected = props.form.accounts.includes(activeVersion.value);

    if (!isAccountSelected) {
        resetActiveVersion();
    }

    // If is only one account selected and if is original active version, we switch active version for that account.
    if (props.form.accounts.length === 1 && activeVersion.value === 0) {
        const firstAccountId = props.form.accounts[0];

        if (firstAccountId !== 0 && getAccountVersion(props.form.versions, firstAccountId)) {
            activeVersion.value = firstAccountId;
        }
    }
}

onMounted(() => {
    setupVersions();
})

watch(() => props.form.accounts, () => {
    setupVersions();
});

const {insertEmoji, focusEditor} = useEditor();
</script>
<template>
  <AccountPicker
    :model-value="form.accounts"
    :accounts="accounts"
    :disabled="!editAllowed"
    :is-selectable="isAccountSelectable"
    :unselectable-reason="accountUnselectableReason"
    class="mb-m"
    @update:model-value="applyAccountSelection"
  />

  <PostVersionsTab
    v-if="form.accounts.length > 1"
    :versions="form.versions"
    :active-version="activeVersion"
    :accounts="accounts"
    :selected-accounts="form.accounts"
    class="mb-m"
    @add="addVersion"
    @remove="removeVersion"
    @select="activeVersion = $event"
  />

  <div class="flex flex-col gap-xs">
    <template v-for="(item, index) in content" :key="index">
      <Editor
        id="postEditor"
        :value="item.body"
        :editable="editAllowed"
        @update="updateContent(index, 'body', $event)"
      >
        <template #default>
          <PostMedia
            :media="item.media"
            @insert="updateContent(index, 'media', [...item.media, ...$event])"
          />

          <Flex
            :responsive="false"
            class="relative justify-between border-t border-border pt-xs mt-m"
          >
            <div v-if="!editAllowed" class="top-0 left-0 absolute w-full h-full z-10"></div>

            <Flex :responsive="false" gap="gap-0">
              <EmojiPicker
                @selected="insertEmoji({ editorId: 'postEditor', emoji: $event })"
                @close="focusEditor({ editorId: 'postEditor' })"
              />

              <ProEditorButton tooltip="Open Hashtag Manager" placement="editor_hashtags">
                <Hashtag />
              </ProEditorButton>

              <ProEditorButton tooltip="Open Variable Manager" placement="editor_variables">
                <Variable />
              </ProEditorButton>

              <ProEditorButton tooltip="Open Template Manager" placement="editor_templates">
                <RectangleGroup />
              </ProEditorButton>

              <ProEditorButton tooltip="AI Assistant" placement="editor_ai">
                <Sparkles />
              </ProEditorButton>
            </Flex>

            <Flex :responsive="false">
              <PostCharacterCount
                :selected-accounts="selectedAccounts"
                :versions="form.versions"
                :active-version="activeVersion"
                :active-content="index"
              />

              <ProEditorButton tooltip="Add first comment" placement="editor_first_comment">
                <Plus />
              </ProEditorButton>
            </Flex>
          </Flex>
        </template>
      </Editor>

      <PostContentValidator
        :selected-accounts="selectedAccounts"
        :active-version="activeVersion"
        :active-content="index"
        :versions="form.versions"
      />
    </template>
  </div>
</template>
