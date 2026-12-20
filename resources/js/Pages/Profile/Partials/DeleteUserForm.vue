<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import ProfileSection from './ProfileSection.vue';

defineProps<{
    /** False while the person's store has orders: the orders need the account. */
    canDelete: boolean;
}>();

const confirmingUserDeletion = ref(false);
const passwordInput = ref<InstanceType<typeof TextInput> | null>(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    if (form.processing) return; // no double submits
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => {
            form.reset();
        },
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <ProfileSection
        title="Delete account"
        :description="
            canDelete
                ? 'Your name, email and login are deleted for good, and you\'re signed out. Orders you placed stay with the stalls, with your delivery address. This can\'t be undone.'
                : 'Your store has orders, so your account has to stay while they\'re open. Ask us to close your store first.'
        "
        heading-id="profile-delete"
    >
        <Button v-if="canDelete" variant="danger" @click="confirmUserDeletion">
            Delete account
        </Button>

        <Modal
            :show="confirmingUserDeletion"
            title="Delete your account?"
            @close="closeModal"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="deleteUser"
            >
                <p class="leading-relaxed">
                    This can't be undone. Enter your password to confirm.
                </p>

                <Field
                    label="Password"
                    :error="form.errors.password"
                    v-slot="{ control }"
                >
                    <TextInput
                        ref="passwordInput"
                        v-model="form.password"
                        v-bind="control"
                        type="password"
                        autocomplete="current-password"
                    />
                </Field>

                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="form.processing"
                        loading-label="Deleting account…"
                    >
                        Delete account
                    </Button>
                    <Button variant="secondary" @click="closeModal">
                        Cancel
                    </Button>
                </div>
            </form>
        </Modal>
    </ProfileSection>
</template>
