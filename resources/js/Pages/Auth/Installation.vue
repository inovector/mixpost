<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import MinimalLayout from "@/Layouts/Minimal.vue";
import Panel from "@/Components/Surface/Panel.vue";
import HorizontalGroup from "@/Components/Layout/HorizontalGroup.vue";
import Error from "@/Components/Form/Error.vue";
import Input from "@/Components/Form/Input.vue";
import Select from "@/Components/Form/Select.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";

defineOptions({ layout: MinimalLayout });

defineProps({
    timezoneList: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
});

const submit = () => {
    form.post(route("mixpost.installation"), {
        onError: () => form.reset("password", "password_confirmation"),
    });
};
</script>
<template>
    <Head title="Installation" />

    <div class="w-full sm:max-w-(--container-lg) mx-auto">
        <form @submit.prevent="submit">
            <Panel>
                <template #title>Installation</template>
                <template #description
                    >Create the admin account to start using Mixpost.</template
                >

                <Error
                    v-for="(error, key) in form.errors"
                    :key="key"
                    :message="error"
                    class="mb-xs"
                />

                <HorizontalGroup>
                    <template #title>
                        <label for="name">Name</label>
                    </template>

                    <Input
                        id="name"
                        v-model="form.name"
                        :error="!!form.errors.name"
                        type="text"
                        class="w-full"
                        required
                        autofocus
                        autocomplete="name"
                    />
                </HorizontalGroup>

                <HorizontalGroup class="mt-m">
                    <template #title>
                        <label for="email">Email</label>
                    </template>

                    <Input
                        id="email"
                        v-model="form.email"
                        :error="!!form.errors.email"
                        type="email"
                        class="w-full"
                        required
                        autocomplete="username"
                    />
                </HorizontalGroup>

                <HorizontalGroup class="mt-m">
                    <template #title>
                        <label for="password">Password</label>
                    </template>

                    <Input
                        id="password"
                        v-model="form.password"
                        :error="!!form.errors.password"
                        type="password"
                        class="w-full"
                        required
                        autocomplete="new-password"
                    />
                </HorizontalGroup>

                <HorizontalGroup class="mt-m">
                    <template #title>
                        <label for="password_confirmation"
                            >Confirm password</label
                        >
                    </template>

                    <Input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :error="!!form.errors.password_confirmation"
                        type="password"
                        class="w-full"
                        required
                        autocomplete="new-password"
                    />
                </HorizontalGroup>

                <!-- The browser's time zone is taken as it is; the list only shows when it was not one we know. -->
                <HorizontalGroup v-if="form.errors.timezone" class="mt-base">
                    <template #title>
                        <label for="timezone">Timezone</label>
                    </template>

                    <Select id="timezone" v-model="form.timezone" :error="true">
                        <optgroup
                            v-for="(list, groupName) in timezoneList"
                            :key="groupName"
                            :label="groupName"
                        >
                            <option
                                v-for="(timezoneName, timezoneCode) in list"
                                :key="timezoneCode"
                                :value="timezoneCode"
                            >
                                {{ timezoneName }}
                            </option>
                        </optgroup>
                    </Select>

                    <template #footer>
                        <Error message="Select your timezone." />
                    </template>
                </HorizontalGroup>

                <PrimaryButton
                    :disabled="form.processing"
                    :is-loading="form.processing"
                    type="submit"
                    class="mt-base"
                >
                    Create account
                </PrimaryButton>
            </Panel>
        </form>
    </div>
</template>
