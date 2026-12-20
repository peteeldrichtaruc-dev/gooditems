<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProfileSection from './ProfileSection.vue';

const page = usePage();
const email = computed(() => page.props.auth.user?.email);

const passwordInput = ref<InstanceType<typeof TextInput> | null>(null);
const currentPasswordInput = ref<InstanceType<typeof TextInput> | null>(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    if (form.processing) return; // no double submits
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <ProfileSection
        title="Password"
        description="Use a long password you don't use anywhere else."
        heading-id="profile-password"
    >
        <form class="space-y-5" novalidate @submit.prevent="updatePassword">
            <!-- Lets password managers match the new password to this account. -->
            <input
                type="text"
                name="username"
                autocomplete="username"
                :value="email"
                hidden
                readonly
            />
            <Field
                label="Current password"
                :error="form.errors.current_password"
                v-slot="{ control }"
            >
                <TextInput
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    v-bind="control"
                    type="password"
                    autocomplete="current-password"
                />
            </Field>

            <Field
                label="New password"
                hint="At least 8 characters."
                :error="form.errors.password"
                v-slot="{ control }"
            >
                <TextInput
                    ref="passwordInput"
                    v-model="form.password"
                    v-bind="control"
                    type="password"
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
                    autocomplete="new-password"
                />
            </Field>

            <Button
                type="submit"
                :loading="form.processing"
                loading-label="Changing password…"
            >
                Change password
            </Button>
        </form>
    </ProfileSection>
</template>
