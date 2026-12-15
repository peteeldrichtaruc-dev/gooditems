<script setup lang="ts">
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { manilaDate, type AdminPayoutRow } from '@/types/admin';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/*
 * Admins only. Requested payouts are the to-do list, oldest first: open one,
 * send the money, then mark it paid with the reference (or decline it).
 */
type Status = 'requested' | 'paid' | 'declined';

const props = defineProps<{
    status: Status;
    counts: Record<Status, number>;
    payouts: Paginated<AdminPayoutRow>;
}>();

const tabs: { status: Status; label: string }[] = [
    { status: 'requested', label: 'To send' },
    { status: 'paid', label: 'Paid' },
    { status: 'declined', label: 'Declined' },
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
        })[props.status],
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
                <template #cell-account="{ row }">{{ row.account }}</template>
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
                    <Price :cents="row.amount_cents" class="font-semibold" />
                </template>
            </DataTable>

            <Pagination :page="payouts" noun="payouts" />
        </div>
    </DashboardLayout>
</template>
