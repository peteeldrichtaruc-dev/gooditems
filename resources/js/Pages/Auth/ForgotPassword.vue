<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Notice from '@/Components/Notice.vue';
import TextInput from '@/Components/TextInput.vue';
import Turnstile from '@/Components/Turnstile.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    status?: string;
}>();

const turnstile = ref<InstanceType<typeof Turnstile> | null>(null);
const checking = ref(false);

const form = useForm({
    turnstile_token: '',
    email: '',
});

const submit = async () => {
    if (checking.value || form.processing) return; // no double submits
    checking.value = true;
    await turnstile.value?.whenReady();
    checking.value = false;

    // Tokens work once: get a fresh one after every attempt, sent or not.
    form.post(route('password.email'), {
        onFinish: () => turnstile.value?.reset(),
    });
};
</script>

<template>
    <AuthLayout
        title="Reset your password"
        intro="Enter the email you signed up with. We'll send you a link to choose a new password."
    >
        <Notice v-if="status" class="mb-5">{{ status }}</Notice>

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
                    autofocus
                    autocomplete="username"
                />
            </Field>

            <Turnstile
                ref="turnstile"
                v-model="form.turnstile_token"
                :error="form.errors.turnstile_token"
                action="password-reset"
                appearance="always"
            />

            <Button
                type="submit"
                block
                :loading="checking || form.processing"
                loading-label="Sending…"
            >
                Email me a reset link
            </Button>
        </form>

        <template #after>
            <p>
                Remembered it?
                <Link :href="route('login')" class="text-link">Log in</Link>
            </p>
        </template>
    </AuthLayout>
</template>
