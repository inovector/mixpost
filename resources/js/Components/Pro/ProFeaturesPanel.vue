<script setup>
import UpgradePro from './UpgradePro.vue'
import SecondaryButton from '../Button/SecondaryButton.vue'
import ProStar from '../../Icons/ProStar.vue'
import ChevronRightIcon from '../../Icons/ChevronRightMini.vue'

// The one place a page names what Pro adds to it, instead of a locked button for every feature.
// Each row opens the upgrade modal on that feature; the button at the end opens it on all of them.
defineProps({
  groups: {
    type: Array,
    required: true
  },
  placement: {
    type: String,
    required: true
  },
  // A narrow column has room for the names, not for what each one does.
  compact: {
    type: Boolean,
    default: false
  },
  // A full-width page lays the rows out in two columns and the networks in one line.
  wide: {
    type: Boolean,
    default: false
  },
  // Off where the page already titles the section.
  withHeading: {
    type: Boolean,
    default: true
  }
})
</script>
<template>
  <section class="flex flex-col gap-m">
    <div v-if="!compact" class="flex items-start justify-between gap-s">
      <div>
        <h2
          v-if="withHeading"
          class="inline-flex items-center gap-xs text-base font-semibold text-fg-neutral-primary"
        >
          <ProStar class="size-4! text-primary-500" />
          Do more with Pro
        </h2>
        <p :class="{ 'mt-xxs': withHeading }" class="text-sm text-fg-neutral-secondary text-pretty">
          Lite covers the essentials. Pro adds the tools below to this page.
        </p>
      </div>

      <div v-if="$slots.action" class="shrink-0 -my-xs">
        <slot name="action" />
      </div>
    </div>

    <h2
      v-else
      class="inline-flex items-center gap-xs text-xs font-medium text-fg-neutral-secondary"
    >
      <ProStar class="size-3.5! text-primary-500" />
      Do more with Pro
    </h2>

    <div v-for="group in groups" :key="group.title" class="flex flex-col gap-xxs">
      <p v-if="group.title" class="mb-xxs text-xs font-medium text-fg-neutral-secondary">
        {{ group.title }}
      </p>

      <UpgradePro v-if="group.networks" :placement="group.placement">
        <template #trigger>
          <button
            type="button"
            :class="wide ? 'sm:grid-cols-7' : ''"
            class="w-full grid grid-cols-4 gap-xxs rounded-default focus-visible:outline-2 focus-visible:outline-primary-500"
          >
            <span
              v-for="network in group.networks"
              :key="network.name"
              class="group flex flex-col items-center gap-xxs px-xxs py-xs rounded-default transition-colors ease-in-out duration-200 hover:bg-container-neutral"
            >
              <component
                :is="network.icon"
                :class="network.colorClass"
                class="size-6! opacity-70 grayscale-[40%] transition ease-in-out duration-200 group-hover:opacity-100 group-hover:grayscale-0"
                aria-hidden="true"
              />
              <span
                class="text-xs font-medium text-fg-neutral-secondary text-center group-hover:text-fg-neutral-primary"
                >{{ network.name }}</span
              >
            </span>
          </button>
        </template>
      </UpgradePro>

      <div
        v-if="group.items?.length"
        :class="wide ? 'sm:grid-cols-2' : ''"
        class="grid grid-cols-1 gap-xxs"
      >
        <UpgradePro
          v-for="item in group.items"
          :key="item.placement"
          :placement="item.placement"
        >
          <template #trigger>
            <button
              type="button"
              class="group w-full flex items-start gap-s rounded-default text-left transition-colors ease-in-out duration-200 hover:bg-container-neutral focus-visible:outline-2 focus-visible:outline-primary-500"
              :class="compact ? 'px-xs py-xxs items-center' : 'p-xs'"
            >
              <span
                class="shrink-0 flex items-center justify-center rounded-default bg-surface text-[#66441e] [:root[data-appearance='dark']_&]:text-fg-neutral-primary group-hover:text-primary-500 transition-colors"
                :class="compact ? 'size-6' : 'size-8'"
              >
                <component :is="item.icon" class="size-4!" />
              </span>

              <span class="min-w-0 flex-1">
                <span class="block text-sm font-medium text-fg-neutral-primary">{{ item.label }}</span>
                <span
                  v-if="!compact && item.desc"
                  class="block mt-px text-sm text-fg-neutral-secondary text-pretty"
                  >{{ item.desc }}</span
                >
              </span>

              <ChevronRightIcon
                class="shrink-0 size-4! text-fg-neutral-tertiary opacity-0 group-hover:opacity-100 transition-opacity"
                :class="{ 'mt-xxs': !compact }"
              />
            </button>
          </template>
        </UpgradePro>
      </div>
    </div>

    <UpgradePro :placement="placement">
      <template #trigger>
        <SecondaryButton :size="compact ? 'sm' : 'md'" class="w-full justify-center">
          <template #icon>
            <ProStar />
          </template>
          See what Pro includes
        </SecondaryButton>
      </template>
    </UpgradePro>
  </section>
</template>
