<script setup lang="ts">
import AddressFields from '@/Components/AddressFields.vue';
import Button from '@/Components/Button.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { AddressFormFields, RegionOption } from '@/types/account';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';

/* Add or edit a saved delivery address. */
const props = defineProps<{
    address: (AddressFormFields & { id: number }) | null;
    regions: RegionOption[];
    defaults: { recipient_name: string; is_default: boolean } | null;
    /** Opened from checkout: saving returns there. */
    fromCheckout?: boolean;
}>();

const a = props.address;
const isFirst = !a && !!props.defaults?.is_default;

const form = useForm<AddressFormFields>({
    label: a?.label ?? '',
    recipient_name: a?.recipient_name ?? props.defaults?.recipient_name ?? '',
    phone: a?.phone ?? '',
    street: a?.street ?? '',
    barangay: a?.barangay ?? '',
    city: a?.city ?? '',
    province: a?.province ?? '',
    region: a?.region ?? null,
    postal_code: a?.postal_code ?? '',
    is_default: a?.is_default ?? props.defaults?.is_default ?? false,
});

const focusFirstError = () =>
    requestAnimationFrame(() =>
        document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus(),
    );

function save() {
    if (form.processing) return; // no double submits
    const options = {
        preserveScroll: 'errors' as const,
        onError: focusFirstError,
    };
    if (a) form.put(route('account.addresses.update', a.id), options);
    else form.post(route('account.addresses.store'), options);
}
</script>

<template>
    <Head :title="address ? 'Edit address' : 'Add an address'" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-12">
            <Link
                :href="
                    fromCheckout
                        ? route('checkout.show')
                        : route('account.addresses.index')
                "
                class="text-link inline-flex items-center gap-1 text-muted"
            >
                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                {{ fromCheckout ? 'Back to checkout' : 'Your addresses' }}
            </Link>
            <h1 class="heading mt-3 text-3xl text-ink md:text-4xl">
                {{ address ? 'Edit address' : 'Add an address' }}
            </h1>

            <form
                class="card mt-6 space-y-6 p-5 md:p-8"
                novalidate
                @submit.prevent="save"
            >
                <AddressFields
                    v-model:form="form"
                    :regions="regions"
                    :show-default="!isFirst && !address?.is_default"
                />
                <p v-if="isFirst" class="text-muted">
                    Your first address becomes your default for checkout.
                </p>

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
                        Save address
                    </Button>
                </div>
            </form>
        </div>
    </StorefrontLayout>
</template>
