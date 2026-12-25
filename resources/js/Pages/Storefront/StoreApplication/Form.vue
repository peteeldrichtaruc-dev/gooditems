<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Checkbox from '@/Components/Checkbox.vue';
import StoreFields from '@/Components/StoreFields.vue';
import Turnstile from '@/Components/Turnstile.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { StoreApplication } from '@/types/sell';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CircleAlert } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

/*
 * Apply for a stall (application null) or edit an application that is in
 * review or was not approved. Four boards, then the human check and one button.
 */
const props = defineProps<{
    application: StoreApplication | null;
    /** The commission on items, like "10%" (first application only). */
    commission?: string;
}>();

const editing = computed(() => props.application !== null);
const resending = computed(() => props.application?.status === 'rejected');

const title = computed(() =>
    !editing.value
        ? 'Apply for a stall'
        : resending.value
          ? 'Fix and send again'
          : 'Edit your application',
);

const submitLabel = computed(() =>
    !editing.value
        ? 'Send application'
        : resending.value
          ? 'Send it again'
          : 'Save changes',
);

const a = props.application;

const form = useForm({
    name: a?.name ?? '',
    slug: a?.slug ?? '',
    tagline: a?.tagline ?? '',
    description: a?.description ?? '',
    logo: null as File | null,
    banner: null as File | null,
    contact_email: a?.contact_email ?? usePage().props.auth.user?.email ?? '',
    contact_phone: a?.contact_phone ?? '',
    address_street: a?.address_street ?? '',
    address_barangay: a?.address_barangay ?? '',
    address_city: a?.address_city ?? '',
    address_province: a?.address_province ?? '',
    address_region: a?.address_region ?? '',
    address_postal_code: a?.address_postal_code ?? '',
    accept_seller_terms: false,
    turnstile_token: '',
});

// Suggest a web address from the name until the seller types their own.
const slugTouched = ref(editing.value);
const slugify = (value: string) =>
    value
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/&/g, ' and ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 60);

watch(
    () => form.name,
    (name) => {
        if (!slugTouched.value) form.slug = slugify(name);
    },
);

const host = computed(() =>
    usePage().props.ziggy.url.replace(/^https?:\/\//, ''),
);

const turnstile = ref<InstanceType<typeof Turnstile> | null>(null);
const checking = ref(false);

const submit = async () => {
    if (checking.value || form.processing) return; // no double submits
    checking.value = true;
    await turnstile.value?.whenReady();
    checking.value = false;

    const options = {
        preserveScroll: 'errors' as const,
        onError: () => {
            turnstile.value?.reset();
            // Take the seller to the first problem.
            requestAnimationFrame(() =>
                document
                    .querySelector<HTMLElement>('[aria-invalid="true"]')
                    ?.focus(),
            );
        },
    };

    if (editing.value) {
        // Files only travel in a multipart POST, so the PUT is spoofed.
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            route('sell.application.update'),
            options,
        );
    } else {
        form.post(route('sell.apply.store'), options);
    }
};
</script>

<template>
    <Head :title="title" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-2xl px-4 pt-8 md:pt-12">
            <h1 class="heading text-3xl text-ink md:text-4xl">{{ title }}</h1>
            <p
                class="mt-3 max-w-prose text-pretty text-lg leading-relaxed text-muted"
            >
                <template v-if="!editing">
                    Our team reads every application and emails you the
                    decision. You can change it while it’s in review.
                </template>
                <template v-else-if="resending">
                    Change what our team asked about, then send it again.
                </template>
                <template v-else>
                    Your application is still in review. Changes go to the same
                    review.
                </template>
            </p>

            <div
                v-if="resending && application?.rejection_reason"
                class="card mt-6 border-l-8 p-5 sm:p-6"
            >
                <h2 class="font-semibold">What our team said</h2>
                <p class="mt-2 whitespace-pre-line leading-relaxed">
                    {{ application.rejection_reason }}
                </p>
            </div>

            <form class="mt-8 space-y-8" novalidate @submit.prevent="submit">
                <StoreFields
                    v-model:form="form"
                    :host="host"
                    :logo-url="application?.logo_url"
                    :banner-url="application?.banner_url"
                    @slug-edited="slugTouched = true"
                />

                <div class="space-y-5">
                    <div v-if="!editing">
                        <Checkbox
                            v-model:checked="form.accept_seller_terms"
                            :aria-invalid="
                                form.errors.accept_seller_terms
                                    ? 'true'
                                    : undefined
                            "
                            :aria-describedby="
                                form.errors.accept_seller_terms
                                    ? 'seller-terms-error'
                                    : undefined
                            "
                        >
                            I’m 18 or older and agree to the
                            <Link
                                :href="route('legal.seller-terms')"
                                class="text-link"
                                target="_blank"
                                >Seller Agreement</Link
                            >, including the {{ commission }} commission on
                            items.
                        </Checkbox>
                        <p
                            v-if="form.errors.accept_seller_terms"
                            id="seller-terms-error"
                            class="mt-1 flex items-start gap-1.5 text-sm font-semibold text-danger"
                        >
                            <CircleAlert
                                class="mt-px h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            <span>{{ form.errors.accept_seller_terms }}</span>
                        </p>
                    </div>
                    <Turnstile
                        ref="turnstile"
                        v-model="form.turnstile_token"
                        :error="form.errors.turnstile_token"
                        action="store-application"
                    />

                    <p
                        v-if="form.hasErrors"
                        role="alert"
                        class="font-semibold text-ink"
                    >
                        Some details need fixing. They’re marked in red above.
                    </p>

                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                        <Button
                            type="submit"
                            :loading="checking || form.processing"
                            loading-label="Saving…"
                        >
                            {{ submitLabel }}
                        </Button>
                        <Link
                            :href="
                                editing
                                    ? route('sell.application')
                                    : route('sell')
                            "
                            class="text-link"
                            >Cancel</Link
                        >
                    </div>
                </div>
            </form>
        </div>
    </StorefrontLayout>
</template>
