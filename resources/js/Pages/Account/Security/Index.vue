<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Notice from '@/Components/Notice.vue';
import TextInput from '@/Components/TextInput.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import { computed, onMounted, ref, watch } from 'vue';

/*
 * Security: two-factor sign-in. Set it up with an authenticator app, keep the
 * recovery codes that appear once after set-up, and turn it off (not allowed
 * for admins and moderators, who must keep it on).
 */
const props = defineProps<{
    enabled: boolean;
    required: boolean;
    enabledSince: string | null;
    setup: { secret: string; uri: string } | null;
    recoveryCodes: string[] | null;
    status: string | null;
}>();

// The setup key in groups of four, which is easier to type or check by eye.
const groupedSecret = computed(
    () => props.setup?.secret.match(/.{1,4}/g)?.join(' ') ?? '',
);

// The QR code is drawn in the browser after mount, so the server render stays
// free of canvas work and the placeholder keeps the layout still.
const qrSrc = ref<string | null>(null);

async function drawQr() {
    if (!props.setup) {
        qrSrc.value = null;

        return;
    }

    qrSrc.value = await QRCode.toDataURL(props.setup.uri, {
        width: 192,
        margin: 1,
    });
}

onMounted(drawQr);
watch(() => props.setup?.uri, drawQr);

const confirmForm = useForm({ code: '' });
const disableForm = useForm({ password: '', code: '' });

function confirmSetup() {
    confirmForm.post(route('account.security.two-factor.confirm'), {
        onError: () => confirmForm.reset('code'),
    });
}

function turnOff() {
    disableForm.delete(route('account.security.two-factor.disable'), {
        preserveScroll: true,
        onError: () => disableForm.reset('code'),
        onFinish: () => disableForm.reset('password'),
    });
}
</script>

<template>
    <Head title="Security" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-page px-4 py-8 md:px-6 md:py-12">
            <h1 class="heading text-3xl text-ink md:text-4xl">Security</h1>
            <p class="mt-3 max-w-prose leading-relaxed">
                Two-factor sign-in asks for a code from your phone, as well as
                your password, each time you log in.
            </p>

            <Notice v-if="status" class="mt-6">{{ status }}</Notice>

            <Notice v-if="required" tone="info" class="mt-6">
                Two-factor sign-in is required for admins and moderators.
            </Notice>

            <section
                v-if="recoveryCodes"
                class="card mt-8 px-4 py-5 md:px-6"
                aria-labelledby="recovery-codes-heading"
            >
                <h2 id="recovery-codes-heading" class="heading text-2xl">
                    Save your recovery codes
                </h2>
                <p class="mt-2 max-w-prose leading-relaxed">
                    Use one of these codes to log in if you lose your phone.
                    Each works once. We won’t show them again, so save them
                    somewhere safe now.
                </p>
                <ul class="mt-5 grid grid-cols-2 gap-2 font-mono text-lg">
                    <li v-for="code in recoveryCodes" :key="code" class="tnum">
                        {{ code }}
                    </li>
                </ul>
            </section>

            <!-- Set-up: not on yet -->
            <section
                v-if="setup"
                class="card mt-8 px-4 py-5 md:px-6"
                aria-labelledby="setup-heading"
            >
                <h2 id="setup-heading" class="heading text-2xl">
                    Turn on two-factor sign-in
                </h2>
                <ol class="mt-3 list-decimal space-y-3 pl-5 leading-relaxed">
                    <li>
                        Open an authenticator app on your phone, such as Google
                        Authenticator or Microsoft Authenticator, and add an
                        account.
                    </li>
                    <li>
                        Scan this QR code with the app, or enter the setup key.
                        <div
                            class="mt-3 flex flex-col gap-5 sm:flex-row sm:items-start"
                        >
                            <img
                                v-if="qrSrc"
                                :src="qrSrc"
                                width="192"
                                height="192"
                                alt="QR code for adding this account to your authenticator app"
                                class="h-48 w-48 shrink-0 rounded"
                            />
                            <div
                                v-else
                                class="h-48 w-48 shrink-0 rounded bg-surface"
                                aria-hidden="true"
                            />
                            <div class="min-w-0">
                                <p class="text-sm">Setup key</p>
                                <code
                                    class="tnum mt-1 block break-all rounded bg-surface px-3 py-2 text-lg"
                                    >{{ groupedSecret }}</code
                                >
                                <p class="mt-2">
                                    On your phone, you can also
                                    <a :href="setup.uri" class="text-link"
                                        >open the setup link</a
                                    >.
                                </p>
                            </div>
                        </div>
                    </li>
                    <li>Enter the 6-digit code the app shows to confirm.</li>
                </ol>

                <form
                    class="mt-5 max-w-md space-y-5"
                    novalidate
                    @submit.prevent="confirmSetup"
                >
                    <Field
                        label="6-digit code"
                        :error="confirmForm.errors.code"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="confirmForm.code"
                            v-bind="control"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            required
                        />
                    </Field>
                    <Button
                        type="submit"
                        :loading="confirmForm.processing"
                        loading-label="Turning on…"
                    >
                        Turn on two-factor sign-in
                    </Button>
                </form>
            </section>

            <!-- On -->
            <section
                v-else-if="enabled"
                class="card mt-8 px-4 py-5 md:px-6"
                aria-labelledby="on-heading"
            >
                <h2
                    id="on-heading"
                    class="heading flex flex-wrap items-center gap-3 text-2xl"
                >
                    Two-factor sign-in
                    <Badge tone="warning">On</Badge>
                </h2>
                <p class="mt-2 leading-relaxed">On since {{ enabledSince }}.</p>

                <form
                    v-if="!required"
                    class="mt-5 max-w-md space-y-5"
                    novalidate
                    @submit.prevent="turnOff"
                >
                    <p class="leading-relaxed">
                        To turn it off, confirm your password and a current
                        code.
                    </p>
                    <Field
                        label="Your password"
                        :error="disableForm.errors.password"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="disableForm.password"
                            v-bind="control"
                            type="password"
                            autocomplete="current-password"
                            required
                        />
                    </Field>
                    <Field
                        label="Code from your app or a recovery code"
                        :error="disableForm.errors.code"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="disableForm.code"
                            v-bind="control"
                            autocomplete="one-time-code"
                            autocapitalize="off"
                            spellcheck="false"
                            required
                        />
                    </Field>
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="disableForm.processing"
                        loading-label="Turning off…"
                    >
                        Turn off two-factor sign-in
                    </Button>
                </form>
            </section>
        </div>
    </StorefrontLayout>
</template>
