<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import MinimalLayout from "@/Layouts/Minimal.vue";
import Panel from "@/Components/Surface/Panel.vue";
import HorizontalGroup from "@/Components/Layout/HorizontalGroup.vue";
import Error from "@/Components/Form/Error.vue";
import Input from "@/Components/Form/Input.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";

defineOptions({ layout: MinimalLayout });

const props = defineProps({
    token: {
        type: String,
        required: true,
    },
    email: {
        type: String,
        default: "",
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: "",
    password_confirmation: "",
});

const submit = () => {
    form.post(route("mixpost.password.store"), {
        onFinish: () => form.reset("password", "password_confirmation"),
    });
};
</script>
<template>
    <Head title="Reset password" />

    <div class="w-full sm:max-w-(--container-lg) mx-auto">
        <form @submit.prevent="submit">
            <Panel>
                <template #title>Reset password</template>

                <Error
                    v-for="(error, key) in form.errors"
                    :key="key"
                    :message="error"
                    class="mb-xs"
                />

                <HorizontalGroup>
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
                        <label for="password">New password</label>
                    </template>

                    <Input
                        id="password"
                        v-model="form.password"
                        :error="!!form.errors.password"
                        type="password"
                        class="w-full"
                        required
                        autofocus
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

                <PrimaryButton
                    :disabled="form.processing"
                    :is-loading="form.processing"
                    type="submit"
                    class="mt-base"
                >
                    Reset password
                </PrimaryButton>
            </Panel>
        </form>
    </div>
</template>
