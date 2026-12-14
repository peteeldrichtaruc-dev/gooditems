<script setup lang="ts">
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { StoreStatus } from '@/types';
import {
    manilaDate,
    type AdminStoreIndexProps,
    type AdminStoreRow,
} from '@/types/admin';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/*
 * Store applications by status. "In review" is the queue: oldest first, so
 * nobody waits longest by accident.
 */
const props = defineProps<AdminStoreIndexProps>();

const tabs: { status: StoreStatus; label: string }[] = [
    { status: 'pending', label: 'In review' },
    { status: 'approved', label: 'Approved' },
    { status: 'rejected', label: 'Not approved' },
    { status: 'suspended', label: 'Suspended' },
];

const pending = computed(() => props.status === 'pending');

const columns = computed<Column[]>(() => [
    { key: 'name', label: 'Store' },
    { key: 'owner', label: 'Owner' },
    { key: 'town', label: 'Town' },
    pending.value
        ? { key: 'submitted_at', label: 'Sent' }
        : { key: 'reviewed_at', label: 'Reviewed' },
    ...(props.status === 'approved' || props.status === 'suspended'
        ? [{ key: 'stall_number', label: 'Stall', align: 'right' as const }]
        : []),
]);

const emptyText = computed(
    () =>
        ({
            pending: 'Nothing to review. New applications show up here.',
            approved: 'No approved stores yet.',
            rejected: 'No applications have been turned down.',
            suspended: 'No stores are suspended.',
        })[props.status],
);

const rowKey = (row: AdminStoreRow) => row.id;
</script>

<template>
    <Head title="Stores · Admin" />

    <DashboardLayout area="admin" title="Stores">
        <div class="space-y-5">
            <nav aria-label="Filter stores by status">
                <ul
                    class="flex gap-1 overflow-x-auto border-b border-board-line"
                >
                    <li v-for="tab in tabs" :key="tab.status" class="shrink-0">
                        <Link
                            :href="
                                route('admin.stores.index', {
                                    status: tab.status,
                                })
                            "
                            class="-mb-px flex h-11 items-center gap-2 border-b-2 px-3 font-semibold"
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
                            <span class="tnum text-sm font-normal"
                                >({{ counts[tab.status] }})</span
                            >
                        </Link>
                    </li>
                </ul>
            </nav>

            <DataTable
                :caption="`Stores: ${tabs.find((t) => t.status === status)?.label}`"
                :columns="columns"
                :rows="stores.data"
                :row-key="rowKey"
                :empty-text="emptyText"
            >
                <template #cell-name="{ row }">
                    <span class="block min-w-48">
                        <Link
                            :href="route('admin.stores.show', row.id)"
                            class="font-semibold underline underline-offset-4 hover:no-underline"
                            >{{ row.name }}</Link
                        >
                        <span class="block text-sm text-board-muted">{{
                            row.tagline
                        }}</span>
                    </span>
                </template>
                <template #cell-owner="{ row }">
                    <span class="whitespace-nowrap">{{ row.owner }}</span>
                </template>
                <template #cell-town="{ row }">
                    <span class="whitespace-nowrap">{{ row.town }}</span>
                </template>
                <template #cell-submitted_at="{ row }">
                    <span class="whitespace-nowrap">{{
                        manilaDate(row.submitted_at)
                    }}</span>
                </template>
                <template #cell-reviewed_at="{ row }">
                    <span class="whitespace-nowrap">{{
                        manilaDate(row.reviewed_at)
                    }}</span>
                </template>
                <template #cell-stall_number="{ row }">
                    <span class="tnum">{{ row.stall_number }}</span>
                </template>
            </DataTable>

            <Pagination :page="stores" noun="stores" />

            <p
                v-if="pending && stores.data.length"
                class="text-sm text-board-muted"
            >
                Oldest first. Open a store to approve it or send it back with a
                reason.
            </p>
        </div>
    </DashboardLayout>
</template>
