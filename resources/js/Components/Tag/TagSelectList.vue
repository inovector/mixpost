<script setup>
import { computed, ref } from 'vue'
import { decomposeString } from '@/helpers'
import Checkbox from '@/Components/Form/Checkbox.vue'
import Tag from '@/Components/DataDisplay/Tag.vue'
import VerticallyScrollableContent from '@/Components/Surface/VerticallyScrollableContent.vue'
import SearchInput from '@/Components/Util/SearchInput.vue'
import NoResult from '@/Components/Util/NoResult.vue'

const props = defineProps({
  modelValue: {
    required: true,
    type: Array
  },
  tags: {
    required: true,
    type: Array
  },
  scrollable: {
    type: Boolean,
    default: true
  },
  maxHeight: {
    type: String,
    default: 'lg'
  },
  autofocus: {
    type: Boolean,
    default: false
  }
})

defineEmits(['update:modelValue'])

const keyword = ref('')

const filteredTags = computed(() => {
  const needle = decomposeString(keyword.value.trim()).toLowerCase()

  if (!needle) {
    return props.tags
  }

  return props.tags.filter(tag => decomposeString(tag.name).toLowerCase().includes(needle))
})
</script>
<template>
  <div>
    <div v-if="tags.length" class="p-s pb-0">
      <SearchInput
        v-model="keyword"
        size="sm"
        :autofocus="autofocus"
        placeholder="Search labels"
      />
    </div>

    <component
      :is="scrollable ? VerticallyScrollableContent : 'div'"
      v-bind="scrollable ? { maxHeight } : {}"
    >
      <div v-if="filteredTags.length" class="p-s flex flex-wrap items-center gap-xs">
        <label v-for="tag in filteredTags" :key="tag.id" class="flex items-center cursor-pointer">
          <Checkbox
            :checked="modelValue"
            :value="tag.id"
            class="mr-1"
            @update:checked="$emit('update:modelValue', $event)"
          />
          <Tag :item="tag" :removable="false" :editable="false" />
        </label>
      </div>

      <NoResult v-else with-padding>No labels found</NoResult>
    </component>
  </div>
</template>
