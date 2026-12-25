<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Checkbox from '@/Components/Checkbox.vue';
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import ProductBoardSkeleton from '@/Components/ProductBoardSkeleton.vue';
import SelectInput from '@/Components/SelectInput.vue';
import Skeleton from '@/Components/Skeleton.vue';
import StoreStallSkeleton from '@/Components/StoreStallSkeleton.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { Paginated } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

/*
 * Local-only reference sheet (/dev/components). Shows every core component in
 * the storefront (brand) register, or the dashboard (product) register with
 * ?register=product. Not linked from anywhere; 404 outside local.
 */
interface StoreRow {
    id: number;
    name: string;
    owner: string;
    status: 'approved' | 'pending' | 'suspended';
    products: number;
    [key: string]: unknown;
}

const props = defineProps<{
    register: 'brand' | 'product';
    rows: StoreRow[];
    pagination: Omit<Paginated<unknown>, 'data'>;
}>();

const form = useForm({
    name: 'Kape Bukid',
    category: null as string | null,
    description: '',
    phone: '',
    agree: false,
});
form.setError('name', 'That store name is taken. Try adding your town.');

const categories = [
    { value: 'coffee', label: 'Coffee & pantry' },
    { value: 'kitchen', label: 'Kitchen & table' },
    { value: 'bags', label: 'Bags & weaving' },
];

const columns: Column[] = [
    { key: 'name', label: 'Store' },
    { key: 'owner', label: 'Owner' },
    { key: 'status', label: 'Status' },
    { key: 'products', label: 'Products', align: 'right' },
    { key: 'actions', label: 'Actions', srOnlyLabel: true, align: 'right' },
];

const statusLabel = {
    approved: 'Approved',
    pending: 'Pending review',
    suspended: 'Suspended',
} as const;

const statusTone = {
    approved: 'brand',
    pending: 'warning',
    suspended: 'ink',
} as const;

const confirming = ref(false);
const saving = ref(false);

// Runs on click only (client), where the global route() from @routes exists.
function flashToast(type: 'success' | 'error') {
    router.post(
        route('dev.components.toast'),
        { type },
        { preserveScroll: true },
    );
}

function fakeSave() {
    saving.value = true;
    setTimeout(() => (saving.value = false), 1500);
}

const product = props.register === 'product';
</script>

<template>
    <Head title="Components" />

    <component
        :is="product ? DashboardLayout : StorefrontLayout"
        v-bind="product ? { area: 'admin', title: 'Components' } : {}"
    >
        <div
            class="space-y-12"
            :class="
                product ? 'max-w-5xl' : 'mx-auto max-w-page px-4 py-12 md:px-6'
            "
        >
            <header class="space-y-2">
                <h1 v-if="!product" class="heading text-5xl">Components</h1>
                <p :class="product ? 'text-muted' : 'text-muted'">
                    Core components in the
                    {{ product ? 'dashboard (product)' : 'storefront (brand)' }}
                    register. Local only.
                    <Link
                        :href="
                            route(
                                'dev.components',
                                product ? {} : { register: 'product' },
                            )
                        "
                        class="font-semibold text-ink underline underline-offset-4"
                        >Switch to the
                        {{ product ? 'storefront' : 'dashboard' }}
                        register</Link
                    >
                </p>
            </header>

            <section class="space-y-4" aria-labelledby="buttons">
                <h2
                    id="buttons"
                    :class="
                        product ? 'text-lg font-semibold' : 'heading text-3xl'
                    "
                >
                    Buttons
                </h2>
                <div class="flex flex-wrap items-center gap-3">
                    <Button>Save store</Button>
                    <Button variant="secondary">Cancel</Button>
                    <Button variant="danger">Delete store</Button>
                    <Button
                        :loading="saving"
                        loading-label="Saving…"
                        @click="fakeSave"
                    >
                        Try loading
                    </Button>
                    <Button disabled>Disabled</Button>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <Button size="sm">Small primary</Button>
                    <Button size="sm" variant="secondary"
                        >Small secondary</Button
                    >
                    <Button size="sm" variant="danger">Small danger</Button>
                    <Button :href="route('home')" size="sm" variant="secondary"
                        >Link as button</Button
                    >
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="form">
                <h2
                    id="form"
                    :class="
                        product ? 'text-lg font-semibold' : 'heading text-3xl'
                    "
                >
                    Form fields
                </h2>
                <form
                    class="max-w-xl space-y-5 border-2 border-ink bg-surface p-5 md:p-6"
                    novalidate
                    @submit.prevent
                >
                    <Field
                        v-slot="{ control }"
                        label="Store name"
                        :error="form.errors.name"
                    >
                        <TextInput
                            v-model="form.name"
                            v-bind="control"
                            autocomplete="organization"
                        />
                    </Field>
                    <Field
                        v-slot="{ control }"
                        label="Category"
                        hint="Where shoppers will find most of your products."
                    >
                        <SelectInput
                            v-model="form.category"
                            v-bind="control"
                            :options="categories"
                            placeholder="Choose a category"
                        />
                    </Field>
                    <Field
                        v-slot="{ control }"
                        label="What you sell"
                        hint="Two or three sentences in your own words."
                    >
                        <TextareaInput
                            v-model="form.description"
                            v-bind="control"
                            placeholder="Single-origin coffee from our family farm in Benguet…"
                        />
                    </Field>
                    <Field v-slot="{ control }" label="Contact number" optional>
                        <TextInput
                            v-model="form.phone"
                            v-bind="control"
                            type="tel"
                            autocomplete="tel"
                            placeholder="0917 123 4567"
                        />
                    </Field>
                    <Field v-slot="{ control }" label="Disabled field">
                        <TextInput
                            model-value="Can't change this"
                            v-bind="control"
                            disabled
                        />
                    </Field>
                    <Checkbox v-model:checked="form.agree"
                        >I'll ship my own orders within 3 days</Checkbox
                    >
                    <div class="flex flex-wrap gap-3">
                        <Button type="submit">Save store</Button>
                        <Button variant="secondary">Cancel</Button>
                    </div>
                </form>
            </section>

            <section class="space-y-4" aria-labelledby="badges">
                <h2
                    id="badges"
                    :class="
                        product ? 'text-lg font-semibold' : 'heading text-3xl'
                    "
                >
                    Badges
                </h2>
                <div class="flex flex-wrap items-center gap-3">
                    <Badge>Draft</Badge>
                    <Badge tone="brand">Approved</Badge>
                    <Badge tone="warning">Pending review</Badge>
                    <Badge tone="ink">Suspended</Badge>
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="skeletons">
                <h2
                    id="skeletons"
                    :class="
                        product ? 'text-lg font-semibold' : 'heading text-3xl'
                    "
                >
                    Skeletons
                </h2>
                <p class="max-w-prose">
                    Only for content that loads after the page (deferred props,
                    partial reloads, load more). The pulse starts after 200ms.
                </p>
                <div class="card max-w-md space-y-3 p-4" aria-hidden="true">
                    <div class="flex items-center gap-3">
                        <Skeleton variant="circle" class="w-10" />
                        <p class="flex-1 font-semibold">
                            <Skeleton variant="text" class="w-1/2" />
                        </p>
                    </div>
                    <Skeleton variant="line" class="w-full" />
                    <Skeleton variant="line" class="w-3/4" />
                    <Skeleton class="h-24 w-full" />
                </div>
                <ul class="grid max-w-3xl grid-cols-2 gap-3 md:grid-cols-3">
                    <li class="flex">
                        <ProductBoardSkeleton class="w-full" />
                    </li>
                    <li class="col-span-2 flex items-start md:col-span-2">
                        <StoreStallSkeleton class="w-full" />
                    </li>
                </ul>
            </section>

            <section class="space-y-4" aria-labelledby="table">
                <h2
                    id="table"
                    :class="
                        product ? 'text-lg font-semibold' : 'heading text-3xl'
                    "
                >
                    Table and pagination
                </h2>
                <div
                    class="space-y-4 bg-surface p-4"
                    :class="product ? '' : 'border-2 border-ink'"
                >
                    <DataTable
                        caption="Stores"
                        :columns="columns"
                        :rows="rows"
                        :row-key="(row) => row.id"
                    >
                        <template #cell-name="{ row }">
                            <span class="font-semibold">{{ row.name }}</span>
                        </template>
                        <template #cell-status="{ row }">
                            <Badge :tone="statusTone[row.status]">{{
                                statusLabel[row.status]
                            }}</Badge>
                        </template>
                        <template #cell-actions="{ row }">
                            <Button size="sm" variant="secondary"
                                >Review
                                <span class="sr-only">{{
                                    row.name
                                }}</span></Button
                            >
                        </template>
                    </DataTable>
                    <Pagination
                        :page="pagination"
                        noun="stores"
                        preserve-scroll
                    />
                    <DataTable
                        caption="Loading stores"
                        :columns="columns"
                        :rows="[]"
                        :row-key="(row: StoreRow) => row.id"
                        loading
                    />
                    <DataTable
                        caption="Stores with no results"
                        :columns="columns"
                        :rows="[]"
                        :row-key="(row: StoreRow) => row.id"
                        empty-text="No stores match these filters. Clear the filters to see every store."
                    />
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="overlays">
                <h2
                    id="overlays"
                    :class="
                        product ? 'text-lg font-semibold' : 'heading text-3xl'
                    "
                >
                    Modal and toasts
                </h2>
                <div class="flex flex-wrap gap-3">
                    <Button variant="danger" @click="confirming = true"
                        >Suspend store…</Button
                    >
                    <Button variant="secondary" @click="flashToast('success')"
                        >Flash a success toast</Button
                    >
                    <Button variant="secondary" @click="flashToast('error')"
                        >Flash an error toast</Button
                    >
                </div>
            </section>
        </div>

        <Modal
            :show="confirming"
            title="Suspend Habi Lane?"
            max-width="md"
            @close="confirming = false"
        >
            <div class="space-y-5 px-5 pb-5 pt-2 sm:px-6 sm:pb-6">
                <p class="text-muted">
                    The store's products disappear from the shop and the owner
                    loses access to their dashboard until you lift the
                    suspension. Open orders still need to ship.
                </p>
                <div class="flex flex-wrap justify-end gap-3">
                    <Button variant="secondary" @click="confirming = false"
                        >Keep store open</Button
                    >
                    <Button variant="danger" @click="confirming = false"
                        >Suspend store</Button
                    >
                </div>
            </div>
        </Modal>
    </component>
</template>
