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
import {
    manilaDate,
    type AdminOrderIndexProps,
    type AdminOrderTab,
} from '@/types/admin';
import { Head, Link, router } from '@inertiajs/vue3';
import { ReceiptText, Search } from 'lucide-vue-next';
import { ref } from 'vue';

/*
 * Every order on the platform, newest first. Read-only: one row per
 * checkout, with each stall's parcel and its step. Tabs show orders that
 * have a parcel at that step.
 */
const props = defineProps<AdminOrderIndexProps>();

const tabs: { status: AdminOrderTab; label: string }[] = [
    { status: 'all', label: 'All' },
    { status: 'pending', label: 'Waiting' },
    { status: 'processing', label: 'Being packed' },
    { status: 'shipped', label: 'On the way' },
    { status: 'delivered', label: 'Delivered' },
    { status: 'cancelled', label: 'Cancelled' },
];

const columns: Column[] = [
    { key: 'number', label: 'Order' },
    { key: 'placed', label: 'Placed', phoneHidden: true },
    { key: 'parcels', label: 'Parcels', phoneHidden: true },
    { key: 'total', label: 'Total', align: 'right' },
];

const q = ref(props.filters.q);
const { busy: searching, track } = useBusy();

function search() {
    if (searching.value) return;
    router.get(
        route('admin.orders.index'),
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

const tabLabel = (status: AdminOrderTab) =>
    tabs.find((tab) => tab.status === status)?.label ?? 'All';
</script>

<template>
    <Head title="Orders · Admin" />

    <DashboardLayout area="admin" title="Orders">
        <div v-if="counts.all" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <nav
                    aria-label="Filter orders by parcel step"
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
                                    route('admin.orders.index', {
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
                    <label for="order-search" class="sr-only"
                        >Search orders by number, shopper or store</label
                    >
                    <TextInput
                        id="order-search"
                        v-model="q"
                        type="search"
                        placeholder="Order number, shopper or store"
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
                :caption="`Orders: ${tabLabel(filters.status)}`"
                :columns="columns"
                :rows="orders.data"
                :row-key="(row) => row.number"
            >
                <template #cell-number="{ row }">
                    <span class="block min-w-40">
                        <Link
                            :href="route('admin.orders.show', row.number)"
                            class="tnum font-semibold underline underline-offset-4 hover:no-underline"
                            >{{ row.number }}</Link
                        >
                        <span class="block text-sm text-board-muted">
                            <template v-if="row.shopper">{{
                                row.shopper
                            }}</template>
                            <template v-else>Deleted account</template>
                            · {{ row.city }}
                        </span>
                        <!-- Phones: Placed and Parcels are hidden, so this carries them. -->
                        <span class="mt-1 block text-sm sm:hidden">
                            {{ manilaDate(row.placed_at) }}
                        </span>
                        <span
                            v-for="parcel in row.parcels"
                            :key="parcel.number"
                            class="mt-1 flex flex-wrap items-center gap-x-2 text-sm sm:hidden"
                        >
                            <span>{{ parcel.store }}</span>
                            <span class="whitespace-nowrap"
                                ><span aria-hidden="true">· </span
                                ><span class="font-semibold">{{
                                    parcel.status_label
                                }}</span></span
                            >
                        </span>
                    </span>
                </template>
                <template #cell-placed="{ row }">
                    <span class="whitespace-nowrap">{{
                        manilaDate(row.placed_at, true)
                    }}</span>
                </template>
                <template #cell-parcels="{ row }">
                    <ul class="min-w-56 space-y-1.5">
                        <li
                            v-for="parcel in row.parcels"
                            :key="parcel.number"
                            class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1"
                        >
                            <span>{{ parcel.store }}</span>
                            <Badge :tone="statusTone[parcel.status]">{{
                                parcel.status_label
                            }}</Badge>
                        </li>
                    </ul>
                </template>
                <template #cell-total="{ row }">
                    <Price :cents="row.total_cents" class="font-semibold" />
                </template>
                <template #empty>
                    <p class="py-4 text-center">
                        No orders match
                        <template v-if="filters.q">“{{ filters.q }}”</template>
                        <template v-if="filters.status !== 'all'">
                            in {{ tabLabel(filters.status) }}</template
                        >.
                        <Link
                            :href="route('admin.orders.index')"
                            class="text-link ml-1"
                            >Show all orders</Link
                        >
                    </p>
                </template>
            </DataTable>

            <Pagination :page="orders" noun="orders" />

            <p class="text-sm text-board-muted">
                Read-only. Each stall moves its own parcel along; an order shows
                under every step its parcels are at.
            </p>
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
                    Every checkout shows up here, with each stall’s parcel and
                    where it is. You can look; the stalls move them along.
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>
