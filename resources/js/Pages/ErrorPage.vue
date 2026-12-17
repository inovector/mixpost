<script setup>
import { Head } from '@inertiajs/vue3'
import MinimalLayout from '@/Layouts/Minimal.vue'
import Panel from '@/Components/Surface/Panel.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'

defineOptions({ layout: MinimalLayout })
</script>
<template>
  <Head :title="$page.props.title" />

  <Panel>
    <template #title>{{ $page.props.title }}</template>

    {{ $page.props.text }}
  </Panel>

  <div class="flex">
    <a :href="route('mixpost.dashboard')" class="mt-base">
      <PrimaryButton>Go home</PrimaryButton>
    </a>
  </div>
</template>
