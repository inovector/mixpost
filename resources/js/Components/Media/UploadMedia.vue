<script setup>
import {computed, ref, watch} from "vue";
import {usePage} from "@inertiajs/vue3";
import {nanoid} from 'nanoid'
import Masonry from "@/Components/Layout/Masonry.vue";
import MediaFile from "@/Components/Media/MediaFile.vue";
import MediaSelectable from "@/Components/Media/MediaSelectable.vue";
import Preloader from "@/Components/Util/Preloader.vue"
import ArrowUpTrayIcon from "@/Icons/ArrowUpTray.vue"
import ArrowUpTrayMiniIcon from "@/Icons/ArrowUpTrayMini.vue"
import SecondaryButton from "@/Components/Button/SecondaryButton.vue"

const props = defineProps({
    maxSelection: {
        type: Number,
        default: 1,
    },
    combinesMimeTypes: {
        type: String,
        default: '',
    },
    selected: {
        type: Array,
        default: []
    },
    toggleSelect: {
        type: Function
    },
    isSelected: {
        type: Function
    },
    columns: {
        type: Number,
        default: 3,
    }
})

const emit = defineEmits(['mediaSelect'])

const mimeTypes = usePage().props.mixpost.mime_types;

const input = ref(null);

const dragEnter = ref(false);

const onDrop = (e) => {
    if (isLoading.value) {
        return;
    }

    dragEnter.value = false;

    const files = filterFiles(e.dataTransfer.files);

    if (files.length) {
        dispatch(files);
    }
}

const onBrowse = (e) => {
    const files = filterFiles(e.target.files);

    if (files.length) {
        input.value.value = null;
        dispatch(files);
    }
}

const filterFiles = (files) => {
    return Array.from(files).filter((file) => {
        return mimeTypes.includes(file.type);
    });
}

const isLoading = ref(false);
const pending = ref([]);
const completed = ref([]);
const active = ref({});

watch(active, () => {
    processJob();

    isLoading.value = Object.keys(active.value).length > 0;
});

const processJob = () => {
    if (active.value.handler) {
        active.value.handler();
    }
}

const addJob = (job) => {
    pending.value.push(job);

    if (Object.keys(active.value).length === 0) {
        startNextJob();
    }
}

const startNextJob = (media) => {
    if (Object.keys(active.value).length > 0) {
        addCompletedJob(active.value, media);

        if (props.toggleSelect) {
            props.toggleSelect(media);
        }
    }

    if (pending.value.length > 0) {
        setActiveJob(pending.value[0]);
        popCurrentJob();
    } else {
        setActiveJob({});
    }
}

const setActiveJob = (job) => {
    active.value = job;
}

const popCurrentJob = () => {
    pending.value.shift();
}

const addCompletedJob = (job, media) => {
    completed.value.push(Object.assign(job, {media}));
}

const dispatch = (files) => {
    files.forEach((file) => {
        addJob({
            id: nanoid(),
            handler: async () => {
                await uploadFile(file).then((media) => {
                    startNextJob(media);
                }).catch((error) => {
                    startNextJob({
                        name: file.name,
                        error: error.response.data.message
                    });
                });
            }
        })
    });
}

const uploadFile = (file) => {
    const formData = new FormData();
    formData.append("file", file);

    return new Promise((resolve, reject) => {
        axios.post(route('mixpost.media.upload'), formData)
            .then(function (response) {
                resolve(response.data);
            })
            .catch(function (error) {
                reject(error);
            });
    });
}

const completedJobs = computed(() => {
    return completed.value.filter(() => true).reverse();
});

</script>
<template>
    <div @dragenter.prevent="dragEnter = !isLoading"
         @drop.prevent="onDrop"
         @dragover.prevent
         :class="dragEnter ? 'border-primary-500 bg-primary-50' : 'border-border-medium-neutral bg-surface'"
         class="relative w-full flex flex-col items-stretch gap-s sm:flex-row sm:items-center rounded-default p-m border transition-colors ease-in-out duration-200">
        <div v-if="dragEnter"
             @dragleave.prevent="dragEnter = false"
             @dragover.prevent
             class="absolute inset-0 z-10"></div>

        <!-- A phone has nothing to drag from, so the field there is a plain button to pick files. -->
        <div class="sm:hidden flex flex-col items-center gap-xs text-center">
            <SecondaryButton class="w-full justify-center" @click="input.click()">
                <template #icon>
                    <ArrowUpTrayMiniIcon/>
                </template>
                Upload files
            </SecondaryButton>

            <span class="text-sm text-fg-neutral-secondary">{{ mimeTypes.join(', ') }}</span>
        </div>

        <div class="hidden sm:flex items-center gap-s min-w-0">
            <div class="flex">
                <ArrowUpTrayIcon class="shrink-0" :class="dragEnter ? 'text-primary-500' : 'text-fg-neutral-secondary'"/>
            </div>
            <div class="min-w-0">
                <span>{{ dragEnter ? 'Drop files to upload' : 'Drag & drop files here, or' }}</span>
                <label v-if="!dragEnter"
                       for="browse"
                       class="ml-xs cursor-pointer text-primary-500 hover:text-primary-700 active:text-primary-700 focus:outline-hidden focus:text-primary-700 transition-colors ease-in-out duration-200">
                    Browse
                </label>
                <span class="block text-sm text-fg-neutral-secondary">{{ mimeTypes.join(', ') }}</span>
            </div>
        </div>

        <Preloader v-if="isLoading" size="lg" :rounded="true"/>
    </div>

    <input
        ref="input"
        id="browse"
        type="file"
        :accept="mimeTypes.join(',')"
        multiple="multiple"
        class="hidden"
        @change="onBrowse"
    />

    <div v-if="completedJobs.length" class="mt-base">
        <Masonry :items="completedJobs" :columns="columns">
            <template #default="{item}">
                <MediaSelectable :active="isSelected(item.media)" :has-selection="props.selected.length > 0" @click="toggleSelect(item.media)">
                    <MediaFile :media="item.media"/>
                </MediaSelectable>
            </template>
        </Masonry>
    </div>
</template>
