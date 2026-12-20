<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Checkbox from '@/Components/Checkbox.vue';
import Field from '@/Components/Field.vue';
import Notice from '@/Components/Notice.vue';
import TextInput from '@/Components/TextInput.vue';
import Turnstile from '@/Components/Turnstile.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();

const turnstile = ref<InstanceType<typeof Turnstile> | null>(null);
const checking = ref(false);

const form = useForm({
    turnstile_token: '',
    email: '',
    password: '',
    remember: false,
});

const submit = async () => {
    if (checking.value || form.processing) return; // no double submits
    checking.value = true;
    await turnstile.value?.whenReady();
    checking.value = false;

    form.post(route('login'), {
        onError: () => turnstile.value?.reset(),
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <AuthLayout title="Log in">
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

            <Field
                label="Password"
                :error="form.errors.password"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.password"
                    v-bind="control"
                    type="password"
                    required
                    autocomplete="current-password"
                />
            </Field>

            <div
                class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
            >
                <Checkbox v-model:checked="form.remember" name="remember"
                    >Keep me logged in</Checkbox
                >
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-link inline-flex min-h-11 items-center"
                >
                    Forgot your password?
                </Link>
            </div>

            <Turnstile
                ref="turnstile"
                v-model="form.turnstile_token"
                :error="form.errors.turnstile_token"
                action="login"
            />

            <Button
                type="submit"
                block
                :loading="checking || form.processing"
                loading-label="Logging in…"
            >
                Log in
            </Button>
        </form>

        <template #after>
            <p>
                New here?
                <Link :href="route('register')" class="text-link"
                    >Create an account</Link
                >
            </p>
        </template>
    </AuthLayout>
</template>
