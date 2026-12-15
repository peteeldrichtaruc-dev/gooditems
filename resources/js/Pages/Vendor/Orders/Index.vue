<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import BusyLabel from '@/Components/BusyLabel.vue';
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import TextInput from '@/Components/TextInput.vue';
import { useBusy } from '@/composables/useBusy';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { statusTone } from '@/orderStatus';
import type { Paginated } from '@/types';
import { manilaDate } from '@/types/admin';
import type { VendorOrderRow } from '@/types/vendor';
import { Head, Link, router } from '@inertiajs/vue3';
import { ReceiptText, Search } from 'lucide-vue-next';
import { ref } from 'vue';

/*
 * The stall's orders: one row per parcel, newest first. Tabs follow the
 * parcel's step so "New" is the to-do list; search by order number or name.
 */
type Tab =
    'all' | 'pending' | 'processing' | 'shipped' | 'delivered' | 'cancelled';

const props = defineProps<{
    filters: { q: string; status: Tab };
    counts: Record<Tab, number>;
    orders: Paginated<VendorOrderRow>;
}>();

const tabs: { status: Tab; label: string }[] = [
    { status: 'all', label: 'All' },
    { status: 'pending', label: 'New' },
    { status: 'processing', label: 'Packing' },
    { status: 'shipped', label: 'On the way' },
    { status: 'delivered', label: 'Delivered' },
    { status: 'cancelled', label: 'Cancelled' },
];

const columns: Column[] = [
    { key: 'number', label: 'Order' },
    { key: 'placed', label: 'Placed', phoneHidden: true },
    { key: 'status', label: 'Status', phoneHidden: true },
    { key: 'items', label: 'Items', align: 'right', phoneHidden: true },
    { key: 'total', label: 'Total', align: 'right' },
];

const q = ref(props.filters.q);

const { busy: searching, track } = useBusy();

function search() {
    if (searching.value) return;
    router.get(
        route('vendor.orders.index'),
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

const tabLabel = (status: Tab) =>
    tabs.find((tab) => tab.status === status)?.label ?? 'All';
</script>

<template>
    <Head title="Orders · Seller" />

    <DashboardLayout area="vendor" title="Orders">
        <div v-if="counts.all" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <nav
                    aria-label="Filter orders by step"
                    class="min-w-0 max-w-full"
                >
                    <ul class="tab-row scroll-cue">
                        <li
                            v-for="tab in tabs"
                            :key="tab.status"
                            class="shrink-0"
                        >
                            <Link
                                :href="
                                    route('vendor.orders.index', {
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
                                <span
                                    class="tnum text-sm"
                                    :class="
                                        tab.status === 'pending' &&
                                        counts.pending > 0
                                            ? 'bg-sun px-1.5 text-ink'
                                            : 'font-normal'
                                    "
                                    >{{
                                        tab.status === 'pending' &&
                                        counts.pending > 0
                                            ? counts.pending
                                            : `(${counts[tab.status]})`
                                    }}</span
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
                    <label for="order-search" class="sr-only"
                        >Search your orders by order number or name</label
                    >
                    <TextInput
                        id="order-search"
                        v-model="q"
                        type="search"
                        placeholder="Order number or name"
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
                :caption="`Your orders: ${tabLabel(filters.status)}`"
                :columns="columns"
                :rows="orders.data"
                :row-key="(row) => row.number"
            >
                <template #cell-number="{ row }">
                    <span class="block min-w-40">
                        <Link
                            :href="route('vendor.orders.show', row.number)"
                            class="tnum font-semibold underline underline-offset-4 hover:no-underline"
                            >{{ row.number }}</Link
                        >
                        <span class="block text-sm text-board-muted">
                            {{ row.recipient_name }} · {{ row.city }}
                        </span>
                        <!-- Phones: Placed, Status and Items are hidden, so this line carries them. -->
                        <span
                            class="mt-1 flex flex-wrap items-center gap-x-2 text-sm sm:hidden"
                        >
                            <span class="font-semibold">{{
                                row.status_label
                            }}</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ manilaDate(row.placed_at) }}</span>
                            <span aria-hidden="true">·</span>
                            <span class="tnum"
                                >{{ row.item_count }}
                                {{
                                    row.item_count === 1 ? 'item' : 'items'
                                }}</span
                            >
                        </span>
                    </span>
                </template>
                <template #cell-placed="{ row }">
                    <span class="whitespace-nowrap">{{
                        manilaDate(row.placed_at, true)
                    }}</span>
                </template>
                <template #cell-status="{ row }">
                    <Badge :tone="statusTone[row.status]">{{
                        row.status_label
                    }}</Badge>
                </template>
                <template #cell-items="{ row }">
                    <span class="tnum">{{ row.item_count }}</span>
                </template>
                <template #cell-total="{ row }">
                    <template v-if="row.status !== 'cancelled'">
                        <Price :cents="row.total_cents" class="font-semibold" />
                        <span class="block text-sm text-board-muted">{{
                            row.paid_online ? 'Paid online' : 'Cash on delivery'
                        }}</span>
                    </template>
                    <span v-else class="text-board-muted">—</span>
                </template>
                <template #empty>
                    <p class="py-4 text-center">
                        No orders match
                        <template v-if="filters.q">“{{ filters.q }}”</template>
                        <template v-if="filters.status !== 'all'">
                            in {{ tabLabel(filters.status) }}</template
                        >.
                        <Link
                            :href="route('vendor.orders.index')"
                            class="text-link ml-1"
                            >Show all orders</Link
                        >
                    </p>
                </template>
            </DataTable>

            <Pagination :page="orders" noun="orders" />
        </div>

        <div
            v-else
            class="flex max-w-3xl flex-wrap items-start gap-4 border border-board-line px-5 py-6"
        >
            <ReceiptText
                class="mt-0.5 h-6 w-6 shrink-0 text-board-muted"
                stroke-width="1.75"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1 space-y-1">
                <p class="font-semibold">No orders yet</p>
                <p class="max-w-prose text-board-muted">
                    When a shopper buys from your stall, the order shows up here
                    and we email you. You pack it, ship it with the courier of
                    your choice. For Cash on Delivery orders, the courier
                    collects the cash.
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>
