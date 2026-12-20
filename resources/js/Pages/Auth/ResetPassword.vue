<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import TextInput from '@/Components/TextInput.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    email: string;
    token: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    if (form.processing) return; // no double submits
    form.post(route('password.store'), {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <AuthLayout
        title="Choose a new password"
        intro="After you save it, log in with the new password."
    >
        <form class="space-y-5" novalidate @submit.prevent="submit">
            <Field
                label="Email"
                :error="form.errors.email"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.email"
                    v-bind="control"
                    type="email"
                    required
                    autocomplete="username"
                />
            </Field>

            <Field
                label="New password"
                hint="At least 8 characters."
                :error="form.errors.password"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.password"
                    v-bind="control"
                    type="password"
                    required
                    autofocus
                    autocomplete="new-password"
                />
            </Field>

            <Field
                label="Type the new password again"
                :error="form.errors.password_confirmation"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.password_confirmation"
                    v-bind="control"
                    type="password"
                    required
                    autocomplete="new-password"
                />
            </Field>

            <Button
                type="submit"
                block
                :loading="form.processing"
                loading-label="Saving…"
            >
                Save new password
            </Button>
        </form>
    </AuthLayout>
</template>
