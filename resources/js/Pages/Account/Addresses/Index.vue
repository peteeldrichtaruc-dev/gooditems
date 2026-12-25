<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import BusyLabel from '@/Components/BusyLabel.vue';
import Button from '@/Components/Button.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { AddressCard } from '@/types/account';
import { Head, Link, router } from '@inertiajs/vue3';
import { MapPin, Pencil, Phone, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

/* The shopper's address book: one board per address, the default first. */
defineProps<{ addresses: AddressCard[] }>();

const busyId = ref<number | null>(null);
const deleting = ref<AddressCard | null>(null);
const removing = ref(false);

function makeDefault(address: AddressCard) {
    if (busyId.value) return;
    router.patch(
        route('account.addresses.default', address.id),
        {},
        {
            preserveScroll: true,
            onStart: () => (busyId.value = address.id),
            onFinish: () => (busyId.value = null),
        },
    );
}

function destroy() {
    const address = deleting.value;
    if (!address || removing.value) return;
    router.delete(route('account.addresses.destroy', address.id), {
        preserveScroll: true,
        onStart: () => (removing.value = true),
        onFinish: () => {
            removing.value = false;
            deleting.value = null;
        },
    });
}
</script>

<template>
    <Head title="Your addresses" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-page px-4 py-8 md:px-6 md:py-12">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h1 class="heading text-3xl text-ink md:text-4xl">
                    Your addresses
                </h1>
                <Button
                    v-if="addresses.length"
                    :href="route('account.addresses.create')"
                >
                    <span class="inline-flex items-center gap-2">
                        <Plus class="h-5 w-5" aria-hidden="true" />
                        Add an address
                    </span>
                </Button>
            </div>

            <EmptyState
                v-if="!addresses.length"
                class="mt-8"
                :icon="MapPin"
                title="No saved addresses yet"
                body="Save where your parcels should go, and checkout takes a few taps. You can keep home, office and family addresses."
                :action-href="route('account.addresses.create')"
                action-label="Add an address"
            />

            <ul v-else class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="address in addresses"
                    :key="address.id"
                    class="card flex flex-col"
                >
                    <div
                        class="flex items-center justify-between gap-3 border-b border-line px-4 py-3"
                    >
                        <h2 class="heading truncate text-2xl">
                            {{ address.label || address.recipient_name }}
                        </h2>
                        <Badge v-if="address.is_default" tone="warning"
                            >Default</Badge
                        >
                    </div>
                    <div class="flex-1 space-y-2 px-4 py-4">
                        <p v-if="address.label" class="font-semibold">
                            {{ address.recipient_name }}
                        </p>
                        <p class="flex items-center gap-2">
                            <Phone
                                class="h-4 w-4 shrink-0 text-muted"
                                aria-hidden="true"
                            />
                            <span class="sr-only">Mobile: </span>
                            <span class="tnum">{{ address.phone }}</span>
                        </p>
                        <address class="not-italic leading-relaxed">
                            <span
                                v-for="line in address.lines"
                                :key="line"
                                class="block"
                                >{{ line }}</span
                            >
                            <span class="block text-muted">{{
                                address.region
                            }}</span>
                        </address>
                    </div>
                    <div
                        class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-dashed border-line px-4 py-2"
                    >
                        <Link
                            :href="route('account.addresses.edit', address.id)"
                            class="inline-flex h-11 items-center gap-2 font-semibold hover:underline"
                        >
                            <Pencil class="h-4 w-4" aria-hidden="true" />
                            Edit<span class="sr-only">
                                {{
                                    address.label || address.recipient_name
                                }}</span
                            >
                        </Link>
                        <button
                            v-if="!address.is_default"
                            type="button"
                            class="inline-flex h-11 items-center gap-2 font-semibold hover:underline disabled:opacity-50"
                            :disabled="busyId !== null"
                            @click="makeDefault(address)"
                        >
                            <BusyLabel
                                :busy="busyId === address.id"
                                loading-label="Updating…"
                                status="Changing your default address…"
                            >
                                Make default
                            </BusyLabel>
                        </button>
                        <button
                            type="button"
                            class="ml-auto inline-flex h-11 items-center gap-2 font-semibold text-muted hover:text-ink"
                            @click="deleting = address"
                        >
                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                            Delete<span class="sr-only">
                                {{
                                    address.label || address.recipient_name
                                }}</span
                            >
                        </button>
                    </div>
                </li>
            </ul>
        </div>

        <Modal
            :show="deleting !== null"
            :title="`Delete ${deleting?.label || 'this address'}?`"
            @close="deleting = null"
        >
            <div class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6">
                <p class="leading-relaxed">
                    It’s removed from your address book. Orders already sent
                    there keep their copy of it.
                    <template v-if="deleting?.is_default">
                        Your next address becomes the default.</template
                    >
                </p>
                <div class="flex flex-wrap gap-3">
                    <Button
                        variant="danger"
                        :loading="removing"
                        @click="destroy"
                        >Delete</Button
                    >
                    <Button variant="secondary" @click="deleting = null"
                        >Cancel</Button
                    >
                </div>
            </div>
        </Modal>
    </StorefrontLayout>
</template>
