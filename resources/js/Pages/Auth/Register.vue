<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import TextInput from '@/Components/TextInput.vue';
import Turnstile from '@/Components/Turnstile.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const turnstile = ref<InstanceType<typeof Turnstile> | null>(null);
const checking = ref(false);

const form = useForm({
    turnstile_token: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = async () => {
    if (checking.value || form.processing) return; // no double submits
    checking.value = true;
    await turnstile.value?.whenReady();
    checking.value = false;

    form.post(route('register'), {
        onError: () => turnstile.value?.reset(),
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <AuthLayout
        title="Create an account"
        intro="One account for every stall: one basket, one checkout, and your orders from each store in one place."
    >
        <form class="space-y-5" novalidate @submit.prevent="submit">
            <Field label="Name" :error="form.errors.name" v-slot="{ control }">
                <TextInput
                    v-model="form.name"
                    v-bind="control"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                />
            </Field>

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
                    autocomplete="email"
                />
            </Field>

            <Field
                label="Password"
                hint="At least 8 characters."
                :error="form.errors.password"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.password"
                    v-bind="control"
                    type="password"
                    required
                    autocomplete="new-password"
                />
            </Field>

            <Field
                label="Type the password again"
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

            <Turnstile
                ref="turnstile"
                v-model="form.turnstile_token"
                :error="form.errors.turnstile_token"
                action="register"
            />

            <Button
                type="submit"
                block
                :loading="checking || form.processing"
                loading-label="Creating account…"
            >
                Create account
            </Button>
            <p class="text-sm leading-relaxed text-kraft-ink">
                By creating an account, you confirm you’re 18 or older and agree
                to the
                <Link :href="route('legal.terms')" class="text-link"
                    >Terms of Use</Link
                >
                and the
                <Link :href="route('legal.privacy')" class="text-link"
                    >Privacy Policy</Link
                >.
            </p>
        </form>

        <template #after>
            <p>
                Already have an account?
                <Link :href="route('login')" class="text-link">Log in</Link>
            </p>
            <p>
                Want to sell? Create an account first, then
                <Link :href="route('sell')" class="text-link"
                    >apply for a stall</Link
                >.
            </p>
        </template>
    </AuthLayout>
</template>
