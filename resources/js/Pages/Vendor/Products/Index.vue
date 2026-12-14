<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import BusyLabel from '@/Components/BusyLabel.vue';
import Button from '@/Components/Button.vue';
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import TextInput from '@/Components/TextInput.vue';
import { useBusy } from '@/composables/useBusy';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import type { VendorProductRow } from '@/types/vendor';
import { Head, Link, router } from '@inertiajs/vue3';
import { ImageOff, Package, Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

/*
 * The seller's products: status tabs, search by name or SKU, and the stock
 * state at a glance. Newest changes first.
 */
type Status = 'all' | 'published' | 'draft';

const props = defineProps<{
    filters: { q: string; status: Status };
    counts: Record<Status, number>;
    products: Paginated<VendorProductRow>;
}>();

const tabs: { status: Status; label: string }[] = [
    { status: 'all', label: 'All' },
    { status: 'published', label: 'Published' },
    { status: 'draft', label: 'Drafts' },
];

const columns: Column[] = [
    { key: 'photo', label: 'Photo', srOnlyLabel: true },
    { key: 'name', label: 'Product' },
    // On phones the line under the name repeats these, so they drop out.
    { key: 'status', label: 'Status', phoneHidden: true },
    { key: 'price', label: 'Price', align: 'right', phoneHidden: true },
    { key: 'stock', label: 'Stock', align: 'right', phoneHidden: true },
];

const q = ref(props.filters.q);

const { busy: searching, track } = useBusy();

function search() {
    if (searching.value) return;
    router.get(
        route('vendor.products.index'),
        {
            q: q.value || undefined,
            status:
                props.filters.status === 'all'
                    ? undefined
                    : props.filters.status,
        },
        { preserveState: true, preserveScroll: true, ...track },
    );
}
</script>

<template>
    <Head title="Products · Seller" />

    <DashboardLayout area="vendor" title="Products">
        <template #actions>
            <Button size="sm" :href="route('vendor.products.create')">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Add a product
            </Button>
        </template>

        <div v-if="counts.all" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <nav aria-label="Filter products by status">
                    <ul class="tab-row scroll-cue">
                        <li
                            v-for="tab in tabs"
                            :key="tab.status"
                            class="shrink-0"
                        >
                            <Link
                                :href="
                                    route('vendor.products.index', {
                                        status:
                                            tab.status === 'all'
                                                ? undefined
                                                : tab.status,
                                        q: filters.q || undefined,
                                    })
                                "
                                class="flex h-11 items-center gap-2 border-b-2 px-3 font-semibold"
                                :class="
                                    filters.status === tab.status
                                        ? 'border-ink text-ink'
                                        : 'border-transparent text-board-muted hover:text-ink'
                                "
                                :aria-current="
                                    filters.status === tab.status
                                        ? 'page'
                                        : undefined
                                "
                            >
                                {{ tab.label }}
                                <span class="tnum text-sm font-normal"
                                    >({{ counts[tab.status] }})</span
                                >
                            </Link>
                        </li>
                    </ul>
                </nav>

                <form
                    role="search"
                    class="flex w-full max-w-sm items-stretch"
                    @submit.prevent="search"
                >
                    <label for="product-search" class="sr-only"
                        >Search your products by name or SKU</label
                    >
                    <TextInput
                        id="product-search"
                        v-model="q"
                        type="search"
                        placeholder="Name or SKU"
                        class="!border-r-0"
                    />
                    <button
                        type="submit"
                        :disabled="searching"
                        :aria-busy="searching || undefined"
                        class="flex w-12 shrink-0 items-center justify-center border-2 border-ink bg-ink text-board hover:bg-ink/90 disabled:cursor-wait"
                    >
                        <BusyLabel
                            :busy="searching"
                            status="Searching…"
                            replace
                        >
                            <Search class="h-5 w-5" aria-hidden="true" />
                        </BusyLabel>
                        <span class="sr-only">Search</span>
                    </button>
                </form>
            </div>

            <DataTable
                :caption="`Your products: ${tabs.find((t) => t.status === filters.status)?.label}`"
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
                        title="No photo yet"
                    >
                        <ImageOff class="h-5 w-5" aria-hidden="true" />
                        <span class="sr-only">No photo yet</span>
                    </span>
                </template>
                <template #cell-name="{ row }">
                    <span class="block min-w-48">
                        <Link
                            :href="route('vendor.products.edit', row.id)"
                            class="font-semibold underline underline-offset-4 hover:no-underline"
                            >{{ row.name }}</Link
                        >
                        <span class="block text-sm text-board-muted">
                            {{
                                [row.sku, row.category ?? 'No category']
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </span>
                        <!-- Phones: Status, Price and Stock are hidden, so this line carries them. -->
                        <span
                            class="mt-1 flex flex-wrap items-center gap-x-2 text-sm sm:hidden"
                        >
                            <span>{{ row.status_label }}</span>
                            <span aria-hidden="true">·</span>
                            <Price
                                v-if="row.price_cents !== null"
                                :cents="row.price_cents"
                            />
                            <span v-else>No price</span>
                            <span aria-hidden="true">·</span>
                            <span
                                :class="{
                                    'font-semibold':
                                        row.stock_state !== 'in_stock',
                                }"
                                >{{
                                    row.stock_state === 'sold_out'
                                        ? 'Sold out'
                                        : `${row.stock} left`
                                }}</span
                            >
                        </span>
                    </span>
                </template>
                <template #cell-status="{ row }">
                    <span class="flex flex-wrap gap-1">
                        <Badge
                            :tone="
                                row.status === 'published' ? 'tarp' : 'neutral'
                            "
                            >{{ row.status_label }}</Badge
                        >
                        <Badge v-if="row.unpublished_by_staff" tone="sun"
                            >Unpublished by staff</Badge
                        >
                    </span>
                </template>
                <template #cell-price="{ row }">
                    <Price
                        v-if="row.price_cents !== null"
                        :cents="row.price_cents"
                    />
                    <span v-else class="text-board-muted">No price</span>
                </template>
                <template #cell-stock="{ row }">
                    <Badge v-if="row.stock_state === 'sold_out'" tone="ink"
                        >Sold out</Badge
                    >
                    <span v-else class="whitespace-nowrap">
                        <Badge v-if="row.stock_state === 'low'" tone="sun"
                            >Low</Badge
                        >
                        <span class="tnum ml-2">{{ row.stock }} left</span>
                    </span>
                </template>
                <template #empty>
                    <p class="py-4 text-center">
                        No products match
                        <template v-if="filters.q">“{{ filters.q }}”</template>
                        <template v-if="filters.status !== 'all'">
                            in
                            {{
                                filters.status === 'draft'
                                    ? 'drafts'
                                    : 'published'
                            }}</template
                        >.
                        <Link
                            :href="route('vendor.products.index')"
                            class="text-link ml-1"
                            >Show all products</Link
                        >
                    </p>
                </template>
            </DataTable>

            <Pagination :page="products" noun="products" />
        </div>

        <div
            v-else
            class="flex max-w-3xl flex-wrap items-start gap-4 border border-board-line px-5 py-6"
        >
            <Package
                class="mt-0.5 h-6 w-6 shrink-0 text-board-muted"
                stroke-width="1.75"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1 space-y-1">
                <p class="font-semibold">No products yet</p>
                <p class="max-w-prose text-board-muted">
                    Add your first product with photos, a price and stock. Save
                    it as a draft until it’s ready; shoppers only see what you
                    publish.
                </p>
            </div>
            <Button size="sm" :href="route('vendor.products.create')"
                >Add a product</Button
            >
        </div>
    </DashboardLayout>
</template>
