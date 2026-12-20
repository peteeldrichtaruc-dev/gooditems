<script setup lang="ts">
import Button from '@/Components/Button.vue';
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { useBusy } from '@/composables/useBusy';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { manilaDate } from '@/types/admin';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ImageOff, Search } from 'lucide-vue-next';
import { ref } from 'vue';

/*
 * What's on the storefront: every published product, newest first, with a
 * way to take one down. Unpublishing needs a reason the seller will read.
 */
interface Row {
    id: number;
    name: string;
    slug: string;
    category: string | null;
    price_cents: number;
    stock: number;
    image_url: string | null;
    store: { id: number; name: string; slug: string };
    published_at: string | null;
}

const props = defineProps<{
    filters: { q: string; store: number | null };
    storeOptions: { value: number; label: string }[];
    products: Paginated<Row>;
}>();

const columns: Column[] = [
    { key: 'photo', label: 'Photo', srOnlyLabel: true },
    { key: 'name', label: 'Product' },
    { key: 'store', label: 'Store' },
    { key: 'price', label: 'Price', align: 'right' },
    { key: 'published_at', label: 'Published' },
    { key: 'actions', label: 'Actions', srOnlyLabel: true },
];

const q = ref(props.filters.q);
const store = ref<number>(props.filters.store ?? 0);

const { busy: filtering, track } = useBusy();

function filter() {
    if (filtering.value) return;
    router.get(
        route('admin.products.index'),
        { q: q.value || undefined, store: store.value || undefined },
        { preserveState: true, preserveScroll: true, ...track },
    );
}

const target = ref<Row | null>(null);
const form = useForm({ reason: '' });

function openUnpublish(row: Row) {
    form.reset();
    form.clearErrors();
    target.value = row;
}

function close() {
    target.value = null;
}

function unpublish() {
    if (form.processing) return; // no double submits
    if (!target.value) return;
    form.post(route('admin.products.unpublish', target.value.id), {
        preserveScroll: true,
        onSuccess: close,
    });
}
</script>

<template>
    <Head title="Products · Admin" />

    <DashboardLayout area="admin" title="Products">
        <div class="space-y-5">
            <p class="max-w-prose text-board-muted">
                Everything shoppers can see right now, newest first. Unpublish a
                product that breaks the rules: it goes back to the seller’s
                drafts with your reason, and we email them.
            </p>

            <form
                role="search"
                class="flex flex-wrap items-end gap-3"
                @submit.prevent="filter"
            >
                <div class="w-full max-w-sm">
                    <label
                        for="admin-product-search"
                        class="mb-1.5 block font-semibold"
                        >Name or SKU</label
                    >
                    <TextInput
                        id="admin-product-search"
                        v-model="q"
                        type="search"
                    />
                </div>
                <div class="w-full max-w-xs">
                    <label
                        for="admin-product-store"
                        class="mb-1.5 block font-semibold"
                        >Store</label
                    >
                    <SelectInput
                        id="admin-product-store"
                        v-model="store"
                        :options="[
                            { value: 0, label: 'All stores' },
                            ...storeOptions,
                        ]"
                    />
                </div>
                <Button
                    type="submit"
                    variant="secondary"
                    :loading="filtering"
                    loading-label="Searching…"
                >
                    <Search class="h-4 w-4" aria-hidden="true" />
                    Search
                </Button>
            </form>

            <DataTable
                caption="Published products"
                :columns="columns"
                :rows="products.data"
                :row-key="(row) => row.id"
            >
                <template #cell-photo="{ row }">
                    <img
                        v-if="row.image_url"
                        :src="row.image_url"
                        alt=""
                        width="48"
                        height="48"
                        loading="lazy"
                        class="h-12 w-12 min-w-12 max-w-none border border-board-line object-cover"
                    />
                    <span
                        v-else
                        class="flex h-12 w-12 min-w-12 items-center justify-center border border-dashed border-board-muted text-board-muted"
                    >
                        <ImageOff class="h-5 w-5" aria-hidden="true" />
                        <span class="sr-only">No photo</span>
                    </span>
                </template>
                <template #cell-name="{ row }">
                    <span class="block min-w-48">
                        <span class="font-semibold">{{ row.name }}</span>
                        <span class="block text-sm text-board-muted">{{
                            row.category ?? 'No category'
                        }}</span>
                        <!-- Phones: the columns to the right start off-screen. -->
                        <span class="mt-1 block text-sm sm:hidden">
                            {{ row.store.name }} ·
                            <Price :cents="row.price_cents" />
                        </span>
                        <Button
                            variant="secondary"
                            size="sm"
                            class="mt-2 sm:hidden"
                            @click="openUnpublish(row)"
                        >
                            Unpublish<span class="sr-only">
                                {{ row.name }}</span
                            >
                        </Button>
                    </span>
                </template>
                <template #cell-store="{ row }">
                    <Link
                        :href="route('stores.show', row.store.slug)"
                        class="whitespace-nowrap underline underline-offset-4 hover:no-underline"
                        >{{ row.store.name }}</Link
                    >
                </template>
                <template #cell-price="{ row }">
                    <Price :cents="row.price_cents" />
                </template>
                <template #cell-published_at="{ row }">
                    <span class="whitespace-nowrap">{{
                        manilaDate(row.published_at)
                    }}</span>
                </template>
                <template #cell-actions="{ row }">
                    <Button
                        variant="secondary"
                        size="sm"
                        @click="openUnpublish(row)"
                    >
                        Unpublish<span class="sr-only"> {{ row.name }}</span>
                    </Button>
                </template>
                <template #empty>
                    <p class="py-4 text-center">
                        <template v-if="filters.q || filters.store">
                            No published products match.
                            <Link
                                :href="route('admin.products.index')"
                                class="text-link ml-1"
                                >Show all</Link
                            >
                        </template>
                        <template v-else>Nothing is published yet.</template>
                    </p>
                </template>
            </DataTable>

            <Pagination :page="products" noun="products" />
        </div>

        <Modal
            :show="target !== null"
            :title="target ? `Unpublish ${target.name}` : undefined"
            max-width="xl"
            @close="close"
        >
            <form
                v-if="target"
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="unpublish"
            >
                <p class="leading-relaxed">
                    It leaves the storefront now and goes back to
                    {{ target.store.name }}’s drafts. The seller reads your
                    reason in an email and on the product, so say what to fix.
                </p>
                <Field
                    label="Reason"
                    hint="At least 20 characters."
                    :error="form.errors.reason"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="form.reason"
                        v-bind="control"
                        :rows="5"
                        maxlength="1000"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="form.processing"
                        loading-label="Unpublishing…"
                    >
                        Unpublish
                    </Button>
                    <Button variant="secondary" @click="close">Cancel</Button>
                </div>
            </form>
        </Modal>
    </DashboardLayout>
</template>
