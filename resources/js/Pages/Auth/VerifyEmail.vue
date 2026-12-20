<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Notice from '@/Components/Notice.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { logOut, signingOut } from '@/logout';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    status?: string;
}>();

const page = usePage();
const email = computed(() => page.props.auth.user?.email);

const form = useForm({});

const submit = () => {
    if (form.processing) return; // no double submits
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <AuthLayout title="Check your email">
        <template #intro>
            We sent a link to
            <strong class="font-semibold text-ink">{{ email }}</strong>. Open it
            to confirm your address, then come back here.
        </template>

        <Notice v-if="verificationLinkSent" class="mb-5">
            We sent a new link. It can take a minute to arrive; check your spam
            folder too.
        </Notice>

        <form class="space-y-4" @submit.prevent="submit">
            <p class="text-board-muted">
                Nothing in your inbox after a few minutes?
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <Button
                    type="submit"
                    :loading="form.processing"
                    loading-label="Sending…"
                >
                    Send the link again
                </Button>
                <Button
                    variant="secondary"
                    :loading="signingOut"
                    loading-label="Logging out…"
                    @click="logOut"
                >
                    Log out
                </Button>
            </div>
        </form>
    </AuthLayout>
</template>
