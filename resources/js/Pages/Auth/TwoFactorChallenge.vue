<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import TextInput from '@/Components/TextInput.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { useForm } from '@inertiajs/vue3';

/*
 * The second step of sign-in. The password was right; this asks for the code
 * from the authenticator app, or one of the recovery codes.
 */
const form = useForm({ code: '' });

function submit() {
    form.post(route('two-factor.challenge.store'), {
        onError: () => form.reset('code'),
    });
}
</script>

<template>
    <AuthLayout
        title="Two-factor sign-in"
        intro="Enter the 6-digit code from your authenticator app. You can also use one of your recovery codes."
    >
        <form class="space-y-5" novalidate @submit.prevent="submit">
            <Field
                label="Code"
                hint="6 digits from your app, or a recovery code."
                :error="form.errors.code"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.code"
                    v-bind="control"
                    required
                    autofocus
                    autocomplete="one-time-code"
                    autocapitalize="off"
                    spellcheck="false"
                />
            </Field>

            <Button
                type="submit"
                block
                :loading="form.processing"
                loading-label="Logging in…"
            >
                Confirm and log in
            </Button>
        </form>

        <template #after>
            <p>
                Lost your app and your recovery codes? Write to support from the
                email on your account.
            </p>
        </template>
    </AuthLayout>
</template>
