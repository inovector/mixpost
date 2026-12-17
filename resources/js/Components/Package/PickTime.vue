<script setup>
import {computed, ref, onMounted, watch} from "vue";
import {format, addHours, parseISO} from "date-fns"
import {utcToZonedTime} from "date-fns-tz";
import useSettings from "@/Composables/useSettings";
import {isTimePast, convertTime12to24} from "@/helpers";
import DialogModal from "@/Components/Modal/DialogModal.vue"
import PrimaryButton from "@/Components/Button/PrimaryButton.vue"
import TertiaryButton from "@/Components/Button/TertiaryButton.vue"
import AlertText from "@/Components/Util/AlertText.vue"
import ExclamationCircleIcon from "@/Icons/ExclamationCircleMini.vue"
import ClockIcon from "@/Icons/Clock.vue"
import { Link } from '@inertiajs/vue3'
import FlatPickr from 'vue-flatpickr-component';
import 'flatpickr/dist/flatpickr.css';
import '@css/overrideFlatPickr.css'

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    date: {
        type: String,
        default: '',
    },
    time: {
        type: String,
        default: '',
    },
    isSubmitActive: {
        type: Boolean,
        default: true
    }
})

const emit = defineEmits(['close', 'update']);

const date = ref();
const time = ref();
const hasErrors = ref(false);

const timePicker = ref();

const {timeZone, timeFormat, weekStartsOn} = useSettings();

const setDateTime = () => {
    if (props.show) {
        if (!props.date && !props.time) {
            // Display the next time if the date and time are null
            const currentTime = utcToZonedTime(new Date().toISOString(), timeZone)

            const [nextDate, nextHour] = format(addHours(currentTime, 1), 'yyyy-MM-dd H').split(' ');

            date.value = nextDate
            time.value = `${nextHour}:00`

            return;
        }

        date.value = props.date;
        time.value = props.time;
    }
}

const validate = () => {
    return new Promise(resolve => {
        // Prevent time value in the past
        const selected = new Date(parseISO(`${date.value} ${time.value}`));

        if (isTimePast(selected, timeZone)) {
            hasErrors.value = true;

            resolve(false);
            return;
        }

        hasErrors.value = false;

        resolve(true);
    });
}

onMounted(() => {
    setDateTime();
});

watch(() => props.show, () => {
    if (props.show) {
        setDateTime();
    }
});

watch([date, time], () => {
    validate();
});

const selectedDateLabel = computed(() => {
    if (!date.value) {
        return '';
    }

    return format(parseISO(date.value), 'EEEE, MMMM d');
});

const confirm = async () => {
    const hour = timePicker.value.querySelector('.flatpickr-hour').value;
    const minutes = timePicker.value.querySelector('.flatpickr-minute').value;

    if (timeFormat === 24) {
        time.value = `${hour}:${minutes}`; // we make sure we have the data that was entered manually (on keyup)
    }

    if (timeFormat === 12) {
        const ampm = timePicker.value.querySelector('.flatpickr-am-pm').innerText;

        time.value = convertTime12to24(`${hour}:${minutes} ${ampm}`); // we make sur sure we have the data that was entered manually (on keyup)
    }

    const isValid = await validate();

    if (!isValid) {
        return;
    }

    emit('update', {
        date: date.value,
        time: time.value
    })

    close();
}

const close = () => {
    date.value = '';
    time.value = '';
    emit('close');
};

const configDatePicker = {
    inline: true,
    dateFormat: 'Y-m-d',
    minDate: "today",
    allowInput: false,
    monthSelectorType: 'static',
    yearSelectorType: 'static',
    static: true,
    locale: {
        firstDayOfWeek: weekStartsOn
    },
    prevArrow: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>',
    nextArrow: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>'
}

const configTimePicker = {
    inline: true,
    timeFormat: 'H:i',
    noCalendar: true,
    enableTime: true,
    time_24hr: timeFormat === 24
}
</script>
<template>
  <DialogModal :show="show" max-width="sm" :closeable="true" @close="close">
    <template #body>
      <div v-if="show" class="pickTime postScheduleCalendar flex flex-col">
        <div class="-mt-s">
          <FlatPickr v-model="date" :config="configDatePicker" />
        </div>

        <div class="mt-base">
          <div class="truncate text-sm font-medium text-fg-neutral-primary">
            {{ selectedDateLabel }}
          </div>

          <div class="mt-s flex items-center gap-xs">
            <ClockIcon class="shrink-0 text-fg-neutral-secondary" />
            <div ref="timePicker" class="w-auto">
              <FlatPickr v-model="time" :config="configTimePicker" />
            </div>
            <Link
              v-tooltip="'Post will be scheduled according to this timezone. Click to update it.'"
              :href="route('mixpost.settings.index')"
              class="ms-auto inline-flex items-center gap-xxs text-sm text-fg-neutral-secondary hover:text-primary-500 transition-colors ease-in-out duration-200"
            >
              {{ timeZone }}
              <ExclamationCircleIcon class="w-4! h-4!" />
            </Link>
          </div>
        </div>

        <AlertText v-if="hasErrors" variant="error" class="mt-base">
          The selected date and time is in the past
        </AlertText>
      </div>
    </template>

    <template #footer>
      <TertiaryButton @click="close">Cancel</TertiaryButton>
      <PrimaryButton :disabled="hasErrors || !isSubmitActive" @click="confirm">Done</PrimaryButton>
    </template>
  </DialogModal>
</template>
