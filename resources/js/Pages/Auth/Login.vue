<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import MinimalLayout from "@/Layouts/Minimal.vue";
import Panel from "@/Components/Surface/Panel.vue";
import HorizontalGroup from "@/Components/Layout/HorizontalGroup.vue";
import Flex from "@/Components/Layout/Flex.vue";
import Error from "@/Components/Form/Error.vue";
import Input from "@/Components/Form/Input.vue";
import Label from "@/Components/Form/Label.vue";
import Checkbox from "@/Components/Form/Checkbox.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import Alert from "@/Components/Util/Alert.vue";

defineOptions({ layout: MinimalLayout });

defineProps({
    isForgotPasswordEnabled: {
        type: Boolean,
        required: true,
    },
});

const form = useForm({
    email: "",
    password: "",
    remember: true,
});

const submit = () => {
    form.post(route("mixpost.login"), {
        onFinish: () => form.reset("password"),
    });
};
</script>
<template>
    <Head title="Sign in" />

    <div class="w-full sm:max-w-(--container-lg) mx-auto">
        <form @submit.prevent="submit">
            <Panel>
                <template #title>Log in to your account</template>
                <template #description>Enter your details below.</template>

                <Alert
                    v-if="$page.props.flash.success"
                    variant="success"
                    :closeable="false"
                    class="mb-m"
                >
                    {{ $page.props.flash.success }}
                </Alert>

                <Alert
                    v-if="$page.props.flash.error"
                    variant="error"
                    :closeable="false"
                    class="mb-m"
                >
                    {{ $page.props.flash.error }}
                </Alert>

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
                        autocomplete="current-password"
                    />
                </HorizontalGroup>

                <div class="mt-m">
                    <Label wraps-control>
                        <Checkbox v-model:checked="form.remember" />
                        Remember me
                    </Label>
                </div>

                <Flex class="justify-between mt-base">
                    <PrimaryButton
                        :disabled="form.processing"
                        :is-loading="form.processing"
                        type="submit"
                    >
                        Log in
                    </PrimaryButton>

                    <Link
                        v-if="isForgotPasswordEnabled"
                        :href="route('mixpost.password.request')"
                        class="link-primary"
                    >
                        Forgot your password?
                    </Link>
                </Flex>
            </Panel>
        </form>
    </div>
</template>
