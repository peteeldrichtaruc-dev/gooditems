<script setup lang="ts">
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { Head } from '@inertiajs/vue3';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    canDeleteAccount: boolean;
}>();
</script>

<template>
    <Head title="Your profile" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-page px-4 pt-8 md:px-6 md:pt-12">
            <h1 class="heading text-3xl text-ink md:text-4xl">Your profile</h1>

            <div class="mt-8 space-y-12 md:mt-10">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                />
                <UpdatePasswordForm />
                <DeleteUserForm :can-delete="canDeleteAccount" />
            </div>
        </div>
    </StorefrontLayout>
</template>
