<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Notice from '@/Components/Notice.vue';
import TextInput from '@/Components/TextInput.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { SignedInDevice } from '@/types/account';
import { Head, useForm } from '@inertiajs/vue3';
import { Laptop, Smartphone } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Signed-in devices: each browser signed in to this account, and a way to sign
 * out all the others. Signing out asks for the password, so someone at an open
 * laptop can't do it on your behalf.
 */
const props = defineProps<{
    devices: SignedInDevice[];
    supported: boolean;
    status: string | null;
}>();

const otherCount = computed(
    () => props.devices.filter((device) => !device.current).length,
);

const form = useForm({ password: '' });

function signOutOthers() {
    form.delete(route('account.devices.destroy-others'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Signed-in devices" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-page px-4 py-8 md:px-6 md:py-12">
            <h1 class="heading text-3xl text-ink md:text-4xl">
                Signed-in devices
            </h1>
            <p class="mt-3 max-w-prose leading-relaxed">
                These are the browsers signed in to your account. If one isn’t
                yours, sign it out below and change your password.
            </p>

            <Notice v-if="status" class="mt-6">{{ status }}</Notice>

            <Notice v-if="!supported" tone="info" class="mt-6">
                We can’t list your devices right now. Please try again later.
            </Notice>

            <ul
                v-else
                class="mt-6 grid gap-4"
                aria-label="Browsers signed in to your account"
            >
                <li
                    v-for="(device, index) in devices"
                    :key="index"
                    class="card flex flex-wrap items-center gap-4 px-4 py-4"
                >
                    <component
                        :is="device.mobile ? Smartphone : Laptop"
                        class="h-6 w-6 shrink-0 text-muted"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <h2
                            class="flex flex-wrap items-center gap-2 font-semibold"
                        >
                            {{ device.device }}
                            <Badge v-if="device.current" tone="warning"
                                >This device</Badge
                            >
                        </h2>
                        <p class="mt-1 text-sm text-muted">
                            <span v-if="device.ip">
                                IP <span class="tnum">{{ device.ip }}</span> ·
                            </span>
                            Active {{ device.last_active }}
                        </p>
                    </div>
                </li>
            </ul>

            <section
                v-if="supported"
                class="card mt-8 px-4 py-5 md:px-6"
                aria-labelledby="sign-out-others-heading"
            >
                <h2 id="sign-out-others-heading" class="heading text-2xl">
                    Sign out of other devices
                </h2>

                <template v-if="otherCount > 0">
                    <p class="mt-2 max-w-prose leading-relaxed">
                        Every other browser is signed out straight away. This
                        device stays signed in.
                    </p>
                    <form
                        class="mt-5 max-w-md space-y-5"
                        @submit.prevent="signOutOthers"
                    >
                        <Field
                            label="Your password"
                            :error="form.errors.password"
                            v-slot="{ control }"
                        >
                            <TextInput
                                v-model="form.password"
                                v-bind="control"
                                type="password"
                                autocomplete="current-password"
                                required
                            />
                        </Field>
                        <Button
                            type="submit"
                            variant="danger"
                            :loading="form.processing"
                            loading-label="Signing out…"
                        >
                            Sign out of {{ otherCount }} other
                            {{ otherCount === 1 ? 'device' : 'devices' }}
                        </Button>
                    </form>
                </template>
                <p v-else class="mt-2 leading-relaxed">
                    You’re signed in on this device only.
                </p>
            </section>
        </div>
    </StorefrontLayout>
</template>
