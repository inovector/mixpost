<script setup>
import Flex from "../Layout/Flex.vue";
import PrimaryButton from "../Button/PrimaryButton.vue";
import Emoji from "../../Icons/Emoji.vue";
import Sparkles from "../../Icons/Sparkles.vue";
</script>
<template>
    <div class="px-m pl-0 blur-xs">
        <div
            class="border bg-surface border-border rounded-default p-m pb-xs text-sm">
            <div class="editable" contenteditable="true" data-placeholder="Write a comment..." aria-disabled="true"/>

            <Flex :responsive="false"
                  class="relative justify-between border-t border-border pt-xs mt-m items-center">
                <Flex>
                    <Emoji/>
                    <Sparkles/>
                </Flex>
                <PrimaryButton size="sm">
                    Send
                </PrimaryButton>
            </Flex>
        </div>
    </div>
</template>
<style lang="css" scoped>
.editable[data-placeholder]:empty:before {
    content: attr(data-placeholder);
    color: #999;
}
.editable.empty:before {
    content: attr(data-placeholder);
    color: #999;
}
</style>
