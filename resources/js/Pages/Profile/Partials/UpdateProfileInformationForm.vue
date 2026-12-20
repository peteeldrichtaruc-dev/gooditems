<script setup lang="ts">
import BusyLabel from '@/Components/BusyLabel.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Notice from '@/Components/Notice.vue';
import TextInput from '@/Components/TextInput.vue';
import type { User } from '@/types';
import { useForm, usePage } from '@inertiajs/vue3';
import ProfileSection from './ProfileSection.vue';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

// The profile routes sit behind the auth middleware, so a user is always signed in here.
const user = usePage().props.auth.user as User;

const form = useForm({
    name: user.name,
    email: user.email,
});

const resend = useForm({});
const resendLink = () => {
    if (resend.processing) return;
    resend.post(route('verification.send'), { preserveScroll: true });
};
</script>

<template>
    <ProfileSection
        title="Your details"
        description="Your name and email. We send order updates and receipts to this email."
        heading-id="profile-details"
    >
        <form
            class="space-y-5"
            novalidate
            @submit.prevent="
                form.processing ||
                form.patch(route('profile.update'), { preserveScroll: true })
            "
        >
            <Field label="Name" :error="form.errors.name" v-slot="{ control }">
                <TextInput
                    v-model="form.name"
                    v-bind="control"
                    type="text"
                    required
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

            <template v-if="mustVerifyEmail && user.email_verified_at === null">
                <Notice v-if="status === 'verification-link-sent'">
                    We sent a new confirmation link to your email.
                </Notice>
                <Notice v-else tone="info">
                    Your email isn't confirmed yet.
                    <button
                        type="button"
                        class="text-link disabled:cursor-wait"
                        :disabled="resend.processing"
                        :aria-busy="resend.processing || undefined"
                        @click="resendLink"
                    >
                        <BusyLabel
                            :busy="resend.processing"
                            loading-label="Sending…"
                            >Send the link again</BusyLabel
                        >
                    </button>
                </Notice>
            </template>

            <Button
                type="submit"
                :loading="form.processing"
                loading-label="Saving…"
            >
                Save details
            </Button>
        </form>
    </ProfileSection>
</template>
