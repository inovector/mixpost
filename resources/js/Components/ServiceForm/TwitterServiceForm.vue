<script setup>
import {ref} from "vue";
import {router} from "@inertiajs/vue3";
import useNotifications from "@/Composables/useNotifications";
import Panel from "@/Components/Surface/Panel.vue";
import Input from "@/Components/Form/Input.vue";
import TwitterIcon from "@/Icons/Twitter.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import HorizontalGroup from "@/Components/Layout/HorizontalGroup.vue";
import Error from "@/Components/Form/Error.vue";
import ReadDocHelp from "@/Components/Util/ReadDocHelp.vue";
import Select from "../Form/Select.vue";
import Checkbox from "../Form/Checkbox.vue";
import Label from "../Form/Label.vue";
import InputHidden from "../Form/InputHidden.vue";
import LabelSuffix from "../Form/LabelSuffix.vue";
import ClipboardCard from "../Util/ClipboardCard.vue";

const props = defineProps({
    form: {
        required: true,
        type: Object
    }
})

const {notify} = useNotifications();
const errors = ref({});

const save = () => {
    errors.value = {};

    router.put(route('mixpost.services.update', {service: 'twitter'}), props.form, {
        preserveScroll: true,
        onSuccess() {
            notify('success', 'X service have been saved');
        },
        onError: (err) => {
            errors.value = err;
        },
    });
}
</script>
<template>
    <Panel>
        <template #title>
            <div class="flex items-center">
                <span class="mr-xs"><TwitterIcon class="text-fg-neutral-primary"/></span>
                <span>X</span>
            </div>
        </template>

        <template #description>
            <a href="https://console.x.com/" class="link" target="_blank">
                Create an App on X</a> and turn on OAuth 2.0 in its authentication settings.
            <ReadDocHelp :href="`${$page.props.mixpost.docs_link}/services/social/x`"
                         class="mt-xs"/>
        </template>

        <HorizontalGroup>
            <template #title>
                <Label for="client_id">Client ID <LabelSuffix danger>*</LabelSuffix></Label>
            </template>

            <Input v-model="form.configuration.client_id"
                   :error="errors['configuration.client_id'] !== undefined"
                   type="text"
                   id="client_id"
                   autocomplete="off"/>

            <template #footer>
                <Error :message="errors['configuration.client_id']"/>
            </template>
        </HorizontalGroup>

        <HorizontalGroup class="mt-base">
            <template #title>
                <Label for="client_secret">Client Secret <LabelSuffix danger>*</LabelSuffix></Label>
            </template>

            <InputHidden v-model="form.configuration.client_secret"
                         :error="errors['configuration.client_secret'] !== undefined"
                         id="client_secret"
                         autocomplete="new-password"/>

            <template #footer>
                <Error :message="errors['configuration.client_secret']"/>
            </template>
        </HorizontalGroup>

        <HorizontalGroup class="mt-base">
            <template #title>
                <Label for="tier">Tier</Label>
            </template>

            <Select v-model="form.configuration.tier"
                    :error="errors['configuration.tier'] !== undefined"
                    id="tier">
                <option value="pay_as_you_go">Pay as you go (Recommended)</option>
                <option value="free">Free</option>
                <option value="basic">Basic</option>
            </Select>

            <template #footer>
                <Error :message="errors['configuration.tier']"/>
            </template>
        </HorizontalGroup>

        <HorizontalGroup class="mt-base">
            <template #title>
                Status
            </template>

            <Label wraps-control>
                <Checkbox v-model:checked="form.active"/>
                Active
            </Label>

            <template #footer>
                <Error :message="errors.active"/>
            </template>
        </HorizontalGroup>

        <PrimaryButton @click="save" class="mt-base">Save</PrimaryButton>
    </Panel>

    <Panel class="mt-base">
        <template #title>Callback URL</template>

        <ClipboardCard full-width>{{ route('mixpost.callbackSocialProvider', {provider: 'twitter'}) }}</ClipboardCard>
    </Panel>
</template>
