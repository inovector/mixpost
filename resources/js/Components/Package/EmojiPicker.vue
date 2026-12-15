<script setup>
import {defineAsyncComponent} from "vue";
import Dropdown from "@/Components/Dropdown/Dropdown.vue"
import FaceSmileMini from "@/Icons/FaceSmileMini.vue"
import GhostButton from "@/Components/Button/GhostButton.vue"
import EmojiPreloader from "../Util/EmojiPreloader.vue";

const EmojiMart = defineAsyncComponent({
    loader: () => import("@/Components/Package/EmojiMart.vue"),
    loadingComponent: EmojiPreloader,
});

defineProps({
    closeOnSelect: {
        type: Boolean,
        default: false
    },
    tooltip: {
        type: String,
        default: 'Emoji'
    }
});

const emit = defineEmits(['selected', 'close'])

const select = (emoji) => {
    emit('selected', emoji);
}
</script>
<template>
  <Dropdown
    placement="bottom-start"
    :closeable-on-content="closeOnSelect"
    width-classes="w-auto"
    @close="$emit('close')"
  >
    <template #trigger>
      <GhostButton v-tooltip="tooltip" size="xs">
        <template #icon>
          <FaceSmileMini />
        </template>
      </GhostButton>
    </template>
    <template #content>
      <EmojiMart @select="select" />
    </template>
  </Dropdown>
</template>
