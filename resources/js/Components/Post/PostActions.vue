<script setup>
import {computed, ref} from "vue";
import {format, parseISO} from "date-fns";
import {router} from "@inertiajs/vue3";
import {usePage} from "@inertiajs/vue3";
import usePostValidator from "../../Composables/usePostValidator.js";
import usePost from "@/Composables/usePost";
import useNotifications from "@/Composables/useNotifications";
import useSettings from "@/Composables/useSettings";
import ConfirmationModal from "@/Components/Modal/ConfirmationModal.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue"
import SecondaryButton from "@/Components/Button/SecondaryButton.vue"
import PickTime from "@/Components/Package/PickTime.vue"
import Badge from "@/Components/DataDisplay/Badge.vue";
import ProviderIcon from "@/Components/Account/ProviderIcon.vue";
import CalendarIcon from "@/Icons/CalendarMini.vue"
import PureButton from "@/Components/Button/PureButton.vue"
import TertiaryButton from "@/Components/Button/TertiaryButton.vue"
import PaperAirplaneIcon from "@/Icons/PaperAirplaneMini.vue"
import XIcon from "@/Icons/XMarkMini.vue"
import Forward from "../../Icons/ForwardMini.vue";
import UpgradePro from "../Pro/UpgradePro.vue";
import ProLabel from "../Pro/ProLabel.vue";

const props = defineProps({
    form: {
        required: true,
        type: Object
    }
});

const {postId, editAllowed} = usePost();
const {validationPassed} = usePostValidator();

const emit = defineEmits(['submit'])

const timePicker = ref(false);

const {timeFormat, weekStartsOn} = useSettings();

const scheduleTime = computed(() => {
    if (props.form.date && props.form.time) {
        return format(new Date(parseISO(props.form.date + ' ' + props.form.time)), `MMM do, ${timeFormat === 24 ? 'kk:mm' : 'h:mmaaa'}`, {
            weekStartsOn: weekStartsOn
        });
    }

    return null;
})

const clearScheduleTime = () => {
    props.form.date = '';
    props.form.time = '';
}

const {notify} = useNotifications();
const isLoading = ref(false);

const canSchedule = computed(() => {
    return (postId.value && props.form.accounts.length) &&
        editAllowed.value &&
        validationPassed.value;
});

const schedule = (postNow = false) => {
    isLoading.value = true;

    axios.post(route('mixpost.posts.schedule', {post: postId.value}), {
        postNow
    }).then((response) => {
        notify('success', response.data, {
            name: 'View in calendar',
            href: route('mixpost.calendar', {date: props.form.date})
        });

        router.visit(route('mixpost.posts.index'));
    }).catch((error) => {
        handleValidationError(error);
    }).finally(() => {
        isLoading.value = false;
    })
}

const handleValidationError = (error) => {
    if (error.response.status !== 422) {
        notify('error', error.response.data.message);
        return;
    }

    const validationErrors = error.response.data.errors;

    const mustRefreshPage = validationErrors.hasOwnProperty('in_history') || validationErrors.hasOwnProperty('publishing');

    if (!mustRefreshPage) {
        notify('error', validationErrors);
    }

    if (mustRefreshPage) {
        router.visit(route('mixpost.posts.edit', {post: postId.value}));
    }
}

const confirmationPostNow = ref(false);

const accounts = computed(() => {
    return usePage().props.accounts.filter(account => props.form.accounts.includes(account.id));
})
</script>
<template>
  <div class="w-full flex items-center border-t border-border">
    <div class="w-full px-base h-nav flex items-center justify-end gap-xs">
      <div v-if="editAllowed" class="group relative flex items-center" role="group">
        <SecondaryButton
          size="md"
          :hidden-text-on-small-screen="true"
          :class="{
            'normal-case!': scheduleTime,
            'group-hover:bg-container-secondary-hover pointer-coarse:pe-10!': scheduleTime && canSchedule
          }"
          @click="timePicker = true"
        >
          <template #icon>
            <CalendarIcon />
          </template>

          {{ scheduleTime ? scheduleTime : 'Pick time' }}
        </SecondaryButton>

        <!-- Laid over the end of the time rather than beside it, so the button keeps the width of the
             time alone. -->
        <div
          v-if="scheduleTime && canSchedule"
          class="absolute inset-y-px end-px flex items-center ps-s pe-xxs rounded-e-default bg-[linear-gradient(to_left,var(--color-container-secondary-hover)_65%,transparent),linear-gradient(to_left,var(--color-surface)_65%,transparent)] pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 pointer-coarse:opacity-100 transition-opacity ease-in-out duration-200"
        >
          <PureButton
            v-tooltip="'Clear time'"
            aria-label="Clear time"
            destructive-on-hover
            class="p-xxs! rounded-square group-hover:pointer-events-auto group-focus-within:pointer-events-auto pointer-coarse:pointer-events-auto"
            @click="clearScheduleTime"
          >
            <template #icon>
              <XIcon />
            </template>
          </PureButton>
        </div>
      </div>

      <!-- A locked schedule is information, not an action: the time is shown without a way in -->
      <div v-else-if="scheduleTime" class="flex items-center gap-xxs px-xs text-fg-neutral-primary">
        <CalendarIcon />
        {{ scheduleTime }}
      </div>

      <PickTime
        :show="timePicker"
        :date="form.date"
        :time="form.time"
        :is-submit-active="editAllowed"
        @close="timePicker = false"
        @update="
          form.date = $event.date;
          form.time = $event.time
        "
      />

      <template v-if="editAllowed">
        <UpgradePro placement="composer_queue">
          <template #trigger>
            <SecondaryButton
              :hidden-text-on-small-screen="true"
              :disabled="!canSchedule || isLoading"
              size="md"
            >
              <template #icon>
                <Forward />
              </template>

              Add to queue

              <ProLabel :with-title="false" padding-class="p-[2px]" class="ms-xxs" />
            </SecondaryButton>
          </template>
        </UpgradePro>

        <PrimaryButton
          :hidden-text-on-small-screen="true"
          :disabled="!canSchedule || isLoading"
          :is-loading="isLoading"
          size="md"
          @click="scheduleTime ? schedule() : (confirmationPostNow = true)"
        >
          <template #icon>
            <PaperAirplaneIcon />
          </template>

          {{ scheduleTime ? 'Schedule' : 'Post now' }}
        </PrimaryButton>
      </template>
    </div>

    <ConfirmationModal :show="confirmationPostNow" @close="confirmationPostNow = false">
      <template #header>Confirm publication</template>
      <template #body>
        This post will be immediately published to the following social accounts. Are you sure?

        <div class="mt-s flex flex-wrap items-center gap-xs">
          <Badge v-for="account in accounts" :key="account.id">
            <ProviderIcon :provider="account.provider" class="w-4! h-4! mr-xs" />
            {{ account.name }}
          </Badge>
        </div>
      </template>
      <template #footer>
        <TertiaryButton @click="confirmationPostNow = false">Cancel</TertiaryButton>
        <PrimaryButton :disabled="isLoading" :is-loading="isLoading" @click="schedule(true)">
          Post now
        </PrimaryButton>
      </template>
    </ConfirmationModal>
  </div>
</template>
