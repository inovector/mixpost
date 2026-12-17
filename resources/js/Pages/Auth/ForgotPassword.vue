<script setup>
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import MinimalLayout from "@/Layouts/Minimal.vue";
import Panel from "@/Components/Surface/Panel.vue";
import HorizontalGroup from "@/Components/Layout/HorizontalGroup.vue";
import Flex from "@/Components/Layout/Flex.vue";
import Error from "@/Components/Form/Error.vue";
import Input from "@/Components/Form/Input.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import Alert from "@/Components/Util/Alert.vue";

defineOptions({ layout: MinimalLayout });

const form = useForm({
    email: "",
});

const success = ref(false);

const submit = () => {
    success.value = false;

    form.post(route("mixpost.password.email"), {
        onSuccess: () => {
            success.value = true;
            form.reset();
        },
    });
};
</script>
<template>
    <Head title="Forgot password" />

    <div class="w-full sm:max-w-(--container-lg) mx-auto">
        <form @submit.prevent="submit">
            <Panel>
                <template #title>Forgot your password?</template>
                <template #description>
                    Enter your email address and we will email you a link to
                    choose a new password.
                </template>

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
                        autofocus
                        autocomplete="username"
                    />
                </HorizontalGroup>

                <Alert
                    v-if="success"
                    :closeable="false"
                    variant="success"
                    class="mt-base"
                >
                    If an account exists for that email, a password reset link
                    is on its way.
                </Alert>

                <Flex class="justify-between mt-base">
                    <PrimaryButton
                        :disabled="form.processing"
                        :is-loading="form.processing"
                        type="submit"
                    >
                        Email password reset link
                    </PrimaryButton>

                    <Link :href="route('mixpost.login')" class="link-primary"
                        >Back to login</Link
                    >
                </Flex>
            </Panel>
        </form>
    </div>
</template>
