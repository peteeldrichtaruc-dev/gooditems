<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import {
    manilaDate,
    type AdminPayoutRow,
    type OwingStore,
} from '@/types/admin';
import type { SettlementRow } from '@/types/vendor';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/*
 * Admins only. Requested payouts are the to-do list, oldest first: open one,
 * send the money, then mark it paid with the reference (or decline it).
 * The other way round: stores that owe us Cash on Delivery commission, and
 * the settlements they've sent (recorded on each store's page).
 */
type Status = 'requested' | 'paid' | 'declined' | 'owed' | 'settlements';
type SettlementListRow = SettlementRow & {
    store: { id: number; name: string };
};

const props = defineProps<{
    status: Status;
    counts: Record<Status, number>;
    payouts: Paginated<AdminPayoutRow> | null;
    owing: OwingStore[];
    settlements: Paginated<SettlementListRow> | null;
}>();

const tabs: { status: Status; label: string }[] = [
    { status: 'requested', label: 'To send' },
    { status: 'paid', label: 'Paid' },
    { status: 'declined', label: 'Declined' },
    { status: 'owed', label: 'Owed to us' },
    { status: 'settlements', label: 'Settlements' },
];

const owingColumns: Column[] = [
    { key: 'store', label: 'Store' },
    { key: 'settled', label: 'Paid so far', align: 'right', phoneHidden: true },
    { key: 'owed', label: 'Owes', align: 'right' },
];

const settlementColumns: Column[] = [
    { key: 'store', label: 'Store' },
    { key: 'reference', label: 'Reference', phoneHidden: true },
    { key: 'received', label: 'Received', phoneHidden: true },
    { key: 'amount', label: 'Amount', align: 'right' },
];

const columns = computed<Column[]>(() => [
    { key: 'store', label: 'Store' },
    { key: 'account', label: 'Send to', phoneHidden: true },
    {
        key: 'date',
        label: props.status === 'requested' ? 'Asked' : 'Decided',
        phoneHidden: true,
    },
    { key: 'amount', label: 'Amount', align: 'right' },
]);

const emptyText = computed(
    () =>
        ({
            requested: 'Nothing to send. New payout requests show here.',
            paid: 'No payouts sent yet.',
            declined: 'No declined payouts.',
        })[props.status as 'requested' | 'paid' | 'declined'],
);
</script>

<template>
    <Head title="Payouts · Admin" />

    <DashboardLayout area="admin" title="Payouts">
        <div class="space-y-5">
            <nav aria-label="Filter payouts by status">
                <ul class="tab-row scroll-cue">
                    <li v-for="tab in tabs" :key="tab.status" class="shrink-0">
                        <Link
                            :href="
                                route('admin.payouts.index', {
                                    status:
                                        tab.status === 'requested'
                                            ? undefined
                                            : tab.status,
                                })
                            "
                            class="flex h-11 items-center gap-2 border-b-2 px-3 font-semibold"
                            :class="
                                status === tab.status
                                    ? 'border-ink text-ink'
                                    : 'border-transparent text-board-muted hover:text-ink'
                            "
                            :aria-current="
                                status === tab.status ? 'page' : undefined
                            "
                        >
                            {{ tab.label }}
                            <span
                                class="tnum text-sm"
                                :class="
                                    tab.status === 'requested' &&
                                    counts.requested > 0
                                        ? 'bg-sun px-1.5 text-ink'
                                        : 'font-normal'
                                "
                                >{{
                                    tab.status === 'requested' &&
                                    counts.requested > 0
                                        ? counts.requested
                                        : `(${counts[tab.status]})`
                                }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </nav>

            <template v-if="status === 'owed'">
                <p class="max-w-prose text-sm text-board-muted">
                    Stores whose Cash on Delivery commission is more than their
                    online earnings. Open a store to record money it sent.
                </p>
                <DataTable
                    caption="Stores that owe us"
                    :columns="owingColumns"
                    :rows="owing"
                    :row-key="(row) => row.id"
                    empty-text="No store owes anything right now."
                >
                    <template #cell-store="{ row }">
                        <Link
                            :href="`${route('admin.stores.show', row.id)}#money-owed`"
                            class="font-semibold underline underline-offset-4 hover:no-underline"
                            >{{ row.name }}</Link
                        >
                    </template>
                    <template #cell-settled="{ row }">
                        <Price :cents="row.settled_cents" />
                    </template>
                    <template #cell-owed="{ row }">
                        <Price :cents="row.owed_cents" class="font-semibold" />
                    </template>
                </DataTable>
            </template>

            <template v-else-if="status === 'settlements' && settlements">
                <DataTable
                    caption="Settlements"
                    :columns="settlementColumns"
                    :rows="settlements.data"
                    :row-key="(row) => row.id"
                    empty-text="No settlements yet. Record one from a store’s page."
                >
                    <template #cell-store="{ row }">
                        <Link
                            :href="`${route('admin.stores.show', row.store.id)}#money-owed`"
                            class="font-semibold underline underline-offset-4 hover:no-underline"
                            >{{ row.store.name }}</Link
                        >
                        <span class="block text-sm text-board-muted"
                            >{{ row.method }}
                            <span class="sm:hidden"
                                >· {{ row.reference }} ·
                                {{ manilaDate(row.received_on) }}</span
                            ></span
                        >
                    </template>
                    <template #cell-reference="{ row }">
                        <span class="tnum">{{ row.reference }}</span>
                    </template>
                    <template #cell-received="{ row }">
                        {{ manilaDate(row.received_on) }}
                    </template>
                    <template #cell-amount="{ row }">
                        <Price
                            :cents="row.amount_cents"
                            class="font-semibold"
                            :class="row.voided ? 'line-through' : ''"
                        />
                        <Badge v-if="row.voided" tone="ink" class="ml-2"
                            >Voided</Badge
                        >
                    </template>
                </DataTable>
                <Pagination :page="settlements" noun="settlements" />
            </template>

            <template v-else-if="payouts">
                <DataTable
                    :caption="`Payouts: ${tabs.find((t) => t.status === status)?.label}`"
                    :columns="columns"
                    :rows="payouts.data"
                    :row-key="(row) => row.id"
                    :empty-text="emptyText"
                >
                    <template #cell-store="{ row }">
                        <Link
                            :href="route('admin.payouts.show', row.id)"
                            class="font-semibold underline underline-offset-4 hover:no-underline"
                            >{{ row.store }}</Link
                        >
                        <span class="block text-sm text-board-muted sm:hidden"
                            >{{ row.account }} ·
                            {{
                                manilaDate(
                                    status === 'requested'
                                        ? row.requested_at
                                        : row.decided_at,
                                )
                            }}</span
                        >
                    </template>
                    <template #cell-account="{ row }">{{
                        row.account
                    }}</template>
                    <template #cell-date="{ row }">
                        {{
                            manilaDate(
                                status === 'requested'
                                    ? row.requested_at
                                    : row.decided_at,
                            )
                        }}
                    </template>
                    <template #cell-amount="{ row }">
                        <Price
                            :cents="row.amount_cents"
                            class="font-semibold"
                        />
                    </template>
                </DataTable>

                <Pagination :page="payouts" noun="payouts" />
            </template>
        </div>
    </DashboardLayout>
</template>
