<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import TextInput from '@/Components/TextInput.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const email = computed(() => page.props.auth.user?.email);

const form = useForm({
    password: '',
});

const submit = () => {
    if (form.processing) return; // no double submits
    form.post(route('password.confirm'), {
        onFinish: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <AuthLayout
        title="Confirm your password"
        intro="This part of your account needs your password again before you go on."
    >
        <form class="space-y-5" novalidate @submit.prevent="submit">
            <!-- Lets password managers offer the saved password for this account. -->
            <input
                type="text"
                name="username"
                autocomplete="username"
                :value="email"
                hidden
                readonly
            />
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
                    autofocus
                    autocomplete="current-password"
                />
            </Field>

            <Button
                type="submit"
                block
                :loading="form.processing"
                loading-label="Confirming…"
            >
                Confirm
            </Button>
        </form>
    </AuthLayout>
</template>
