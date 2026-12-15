<script setup>
import {ref} from "vue";
import DialogModal from "../Modal/DialogModal.vue";
import LockOpen from "../../Icons/LockOpen.vue";
import Check from "../../Icons/Check.vue";
import QuestionMarkCircle from "../../Icons/QuestionMarkCircle.vue";
import ProLabel from "./ProLabel.vue";
import UnlockButton from "./UnlockButton.vue";

const show = ref(false);

const open = () => {
    show.value = true;
}

const close = () => {
    show.value = false;
}

const features = [
    {
        name: 'Publishing on Instagram, LinkedIn, Pinterest, TikTok and YouTube',
        desc: '',
    },
    {
        name: 'Workspaces',
        desc: 'Manage several brands, and businesses by organizing the social accounts, members, posts, and assets into dedicated spaces.',
    },
    {
        name: 'AI Assistant',
        desc: 'AI Assistant transforms how you manage social media by offering smart suggestions and providing insights to optimize your posts for maximum engagement.',
    },
    {
        name: 'Queue',
        desc: 'Build the habit of creating content for your audience and make your posting times more natural and less robotic.',
    },
    {
        name: 'Variables',
        desc: 'Insert variable text into your posts at the time of publication by using dynamic and custom variables.',
    },
    {
        name: 'Hashtag groups',
        desc: 'Enhance your social media strategy with organized hashtag groups.',
    },
    {
        name: 'Post templates',
        desc: 'Maximizing efficiency with reusable post templates.',
    },
    {
        name: 'Multilingual',
        desc: 'Manage operations in your language. Quickly switch between languages.',
    },
    {
        name: 'Post first comment/Thread',
        desc: 'Automatically add impactful first comments to your posts to boost engagement and extend conversations.',
    },
    {
        name: 'Post Activity',
        desc: 'Track each post&rsquo;s history and engage with team members through comments and reactions to streamline collaboration and feedback.',
    },
    {
        name: 'Approval flow',
        desc: "Review and approve posts before publishing to uphold quality and brand alignment across your team's content.",
    },
    {
        name: 'Webhooks',
        desc: 'A powerful feature designed to enhance your workflow by enabling real-time communication between Mixpost and your favorite external services.',
    },
    {
        name: 'API',
        desc: 'An advanced feature that opens up a world of possibilities by allowing third-party services to seamlessly communicate with your Mixpost instance.',
    },
    {
        name: 'White Label Logo',
        desc: 'Customize your branding by easily updating the logo to match your identity.',
    }
];
</script>
<template>
  <div v-if="!$slots.trigger" role="button" class="relative" @click="open">
    <ProLabel />
  </div>

  <div v-else role="button" class="relative" @click="open">
    <slot name="trigger" />
  </div>

  <DialogModal
    :show="show"
    max-width="lg"
    :closeable="true"
    :scrollable-body="true"
    @close="close"
  >
    <template #header>
      <span class="inline-flex items-center gap-xs">
        <LockOpen class="text-primary-500" />
        Unlock Pro Features
      </span>
    </template>

    <template #body>
      <p class="font-medium text-fg-neutral-primary">
        Maximize your impact with Mixpost Pro features.
      </p>
      <p class="mt-xs text-sm text-fg-neutral-secondary">
        Mixpost Pro gives powerful tools for efficient social media management, saving time and
        boosting collaboration for impactful content creation.
      </p>

      <UnlockButton />

      <div class="mt-base pt-base border-t border-border">
        <p class="text-sm">Mixpost <span class="font-medium">Pro</span> gives:</p>
        <ul class="mt-s flex flex-col gap-xs">
          <li
            v-for="(feature, index) in features"
            :key="index"
            class="flex items-center gap-xs text-sm"
          >
            <Check class="shrink-0 w-4! h-4! text-fg-success" />
            <span>{{ feature.name }}</span>
            <QuestionMarkCircle
              v-if="feature.desc"
              v-tooltip="feature.desc"
              class="shrink-0 w-4! h-4! text-fg-neutral-tertiary"
            />
          </li>
        </ul>
      </div>
    </template>
  </DialogModal>
</template>
