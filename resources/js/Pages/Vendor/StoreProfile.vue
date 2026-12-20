<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import StoreFields from '@/Components/StoreFields.vue';
import Switch from '@/Components/Switch.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { VendorStoreProfile } from '@/types/vendor';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/*
 * The seller's store profile: the same details as the application (the web
 * address is fixed now) plus the flat shipping fee per order and whether the
 * stall takes Cash on Delivery.
 */
const props = defineProps<{
    store: VendorStoreProfile;
    shipping: { suggested: boolean; max_label: string };
    payment: { accepts_cod: boolean; limit_blocked: boolean };
}>();

const s = props.store;

const form = useForm({
    name: s.name,
    slug: s.slug,
    tagline: s.tagline,
    description: s.description,
    logo: null as File | null,
    banner: null as File | null,
    contact_email: s.contact_email ?? '',
    contact_phone: s.contact_phone ?? '',
    address_street: s.address_street,
    address_barangay: s.address_barangay,
    address_city: s.address_city,
    address_province: s.address_province,
    address_region: s.address_region,
    address_postal_code: s.address_postal_code,
    shipping_fee: s.shipping_fee ?? '',
    accepts_cod: props.payment.accepts_cod,
});

const host = computed(() =>
    usePage().props.ziggy.url.replace(/^https?:\/\//, ''),
);

function save() {
    if (form.processing) return; // no double submits
    // Files travel in a multipart POST, so the PUT is spoofed. Blank fee = not set yet.
    form.transform((data) => ({
        ...data,
        _method: 'put',
        shipping_fee: data.shipping_fee === '' ? null : data.shipping_fee,
        accepts_cod: data.accepts_cod ? 1 : 0,
    })).post(route('vendor.store.update'), {
        preserveScroll: 'errors',
        onSuccess: () => form.reset('logo', 'banner'),
        onError: () =>
            requestAnimationFrame(() =>
                document
                    .querySelector<HTMLElement>('[aria-invalid="true"]')
                    ?.focus(),
            ),
    });
}
</script>

<template>
    <Head title="Store profile · Seller" />

    <DashboardLayout area="vendor" title="Store profile">
        <form class="max-w-2xl space-y-8" novalidate @submit.prevent="save">
            <section
                aria-labelledby="shipping-title"
                class="space-y-5 border border-board-line p-5"
            >
                <div>
                    <h2 id="shipping-title" class="text-lg font-semibold">
                        Shipping fee
                    </h2>
                    <p class="mt-1 text-board-muted">
                        One flat fee per order from your store, wherever it
                        ships in the Philippines. Shoppers see it before they
                        pay.
                    </p>
                </div>
                <Field
                    label="Fee per order, in pesos"
                    :hint="
                        shipping.suggested
                            ? `Filled in with ${$page.props.appName}’s suggested fee. Change it if you like, then save. Enter 0 if shipping is free. Up to ${shipping.max_label}.`
                            : `Enter 0 if shipping is free. Up to ${shipping.max_label}.`
                    "
                    :error="form.errors.shipping_fee"
                    v-slot="{ control }"
                >
                    <div class="flex max-w-48 items-stretch">
                        <span
                            class="flex items-center border-2 border-r-0 border-ink bg-board-line px-3 font-semibold"
                            aria-hidden="true"
                            >₱</span
                        >
                        <TextInput
                            v-model="form.shipping_fee"
                            v-bind="control"
                            type="text"
                            inputmode="decimal"
                            placeholder="0.00"
                            class="tnum"
                        />
                    </div>
                </Field>
            </section>

            <section
                aria-labelledby="payment-title"
                class="space-y-4 border border-board-line p-5"
            >
                <div>
                    <h2 id="payment-title" class="text-lg font-semibold">
                        Payment
                    </h2>
                    <p class="mt-1 text-board-muted">
                        Shoppers can always pay for your items online ({{
                            $page.props.onlinePayment.summary
                        }}).
                    </p>
                </div>
                <Switch id="accepts-cod" v-model="form.accepts_cod">
                    Accept Cash on Delivery
                    <template #hint>
                        Many shoppers prefer to pay in cash when the parcel
                        arrives. If a shopper refuses a parcel, you pay shipping
                        both ways. With it off, shoppers pay for your items
                        online; orders already placed stay as they are.
                    </template>
                </Switch>
                <p
                    v-if="form.accepts_cod && payment.limit_blocked"
                    class="max-w-prose text-sm leading-relaxed"
                >
                    <span class="font-semibold text-price">Off for now:</span>
                    you owe {{ $page.props.appName }} the Cash on Delivery limit
                    or more. It comes back on its own once you pay it down.
                    <Link
                        :href="route('vendor.earnings.index')"
                        class="font-semibold underline underline-offset-4"
                        >See what you owe</Link
                    >
                </p>
                <p
                    v-if="form.errors.accepts_cod"
                    class="text-sm font-semibold text-price"
                >
                    {{ form.errors.accepts_cod }}
                </p>
            </section>

            <StoreFields
                v-model:form="form"
                :host="host"
                :slug-editable="false"
                :logo-url="store.logo_url"
                :banner-url="store.banner_url"
            />

            <div class="space-y-4">
                <p
                    v-if="form.hasErrors"
                    role="alert"
                    class="font-semibold text-ink"
                >
                    Some details need fixing. They’re marked in red above.
                </p>
                <Button
                    type="submit"
                    :loading="form.processing"
                    loading-label="Saving…"
                >
                    Save store profile
                </Button>
            </div>
        </form>
    </DashboardLayout>
</template>
