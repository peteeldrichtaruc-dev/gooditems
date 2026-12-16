<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { problemTone, type ProblemStatus } from '@/types/problems';
import { Head, Link } from '@inertiajs/vue3';
import { MessageSquareWarning } from 'lucide-vue-next';

/*
 * Problem reports for staff. "Waiting for us" is the queue, longest waiting
 * first; the other tabs are for looking things up.
 */
type Tab = 'escalated' | 'open' | 'resolved';

interface Row {
    id: number;
    reference: string;
    parcel: string;
    store: string;
    reason: string;
    status: ProblemStatus;
    status_label: string;
    resolution_label: string | null;
    items: string;
    total_cents: number;
    waiting: string | null;
    created_at: string;
}

const props = defineProps<{
    tab: Tab;
    counts: Record<Tab, number>;
    reports: Paginated<Row>;
}>();

const tabs: { key: Tab; label: string; empty: string }[] = [
    {
        key: 'escalated',
        label: 'Waiting for us',
        empty: 'Nothing is waiting for a decision.',
    },
    {
        key: 'open',
        label: 'With the stall',
        empty: 'No reports are with a stall right now.',
    },
    { key: 'resolved', label: 'Resolved', empty: 'Nothing resolved yet.' },
];

const total = Object.values(props.counts).reduce((a, b) => a + b, 0);
</script>

<template>
    <Head title="Problems · Admin" />

    <DashboardLayout area="admin" title="Problems">
        <div v-if="total" class="max-w-5xl space-y-5">
            <nav aria-label="Filter problems" class="min-w-0 max-w-full">
                <ul class="tab-row scroll-cue">
                    <li v-for="t in tabs" :key="t.key" class="shrink-0">
                        <Link
                            :href="
                                route('admin.problems.index', {
                                    tab:
                                        t.key === 'escalated'
                                            ? undefined
                                            : t.key,
                                })
                            "
                            class="flex h-11 items-center gap-2 border-b-2 px-3 font-semibold"
                            :class="
                                tab === t.key
                                    ? 'border-ink text-ink'
                                    : 'border-transparent text-board-muted hover:text-ink'
                            "
                            :aria-current="tab === t.key ? 'page' : undefined"
                        >
                            {{ t.label }}
                            <span
                                class="tnum text-sm"
                                :class="
                                    t.key === 'escalated' && counts.escalated
                                        ? 'bg-sun px-1.5 text-ink'
                                        : 'font-normal'
                                "
                                >{{
                                    t.key === 'escalated' && counts.escalated
                                        ? counts.escalated
                                        : `(${counts[t.key]})`
                                }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </nav>

            <p v-if="!reports.data.length" class="text-board-muted">
                {{ tabs.find((t) => t.key === tab)?.empty }}
            </p>

            <ul
                v-else
                class="divide-y divide-board-line border border-board-line"
            >
                <li v-for="report in reports.data" :key="report.id">
                    <Link
                        :href="route('admin.problems.show', report.id)"
                        class="block space-y-1.5 px-4 py-4 hover:bg-board-line/40 focus-visible:bg-board-line/40 md:px-5"
                    >
                        <span
                            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
                        >
                            <span class="font-semibold"
                                >{{ report.reason }} · {{ report.store }}</span
                            >
                            <Badge :tone="problemTone[report.status]">{{
                                report.resolution_label ?? report.status_label
                            }}</Badge>
                        </span>
                        <span class="block text-board-muted">{{
                            report.items
                        }}</span>
                        <span class="block text-sm text-board-muted">
                            {{ report.reference }} · parcel
                            <span class="tnum">{{ report.parcel }}</span> ·
                            <Price :cents="report.total_cents" /> · reported
                            {{ report.created_at }}
                            <template v-if="report.waiting">
                                ·
                                <span class="font-semibold text-ink"
                                    >waiting {{ report.waiting }}</span
                                >
                            </template>
                        </span>
                    </Link>
                </li>
            </ul>

            <Pagination :page="reports" noun="reports" />
        </div>

        <div
            v-else
            class="flex max-w-3xl flex-wrap items-start gap-4 border border-board-line px-5 py-6"
        >
            <MessageSquareWarning
                class="mt-0.5 h-6 w-6 shrink-0 text-board-muted"
                stroke-width="1.75"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1 space-y-1">
                <p class="font-semibold">No problem reports yet</p>
                <p class="max-w-prose text-board-muted">
                    Reports come here when a stall doesn’t reply in time, a
                    return isn’t confirmed, or a shopper asks us to look.
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>
