<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Pagination from '@/Components/Pagination.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { problemTone, type VendorProblemRow } from '@/types/problems';
import { Link } from '@inertiajs/vue3';
import { MessageSquareWarning } from 'lucide-vue-next';

/*
 * Problems shoppers reported on the stall's parcels. "Needs a reply" is the
 * to-do list, soonest deadline first.
 */
type Tab = 'open' | 'returns' | 'escalated' | 'resolved';

const props = defineProps<{
    tab: Tab;
    counts: Record<Tab, number>;
    reports: Paginated<VendorProblemRow>;
    reportDays: number;
    replyDays: number;
}>();

const tabs: { key: Tab; label: string; empty: string }[] = [
    {
        key: 'open',
        label: 'Needs a reply',
        empty: 'Nothing waiting for a reply.',
    },
    {
        key: 'returns',
        label: 'Coming back',
        empty: 'No items on their way back to you.',
    },
    {
        key: 'escalated',
        label: 'With our team',
        empty: 'Nothing is with the Gooditems team.',
    },
    { key: 'resolved', label: 'Resolved', empty: 'Nothing resolved yet.' },
];

const total = Object.values(props.counts).reduce((a, b) => a + b, 0);
</script>

<template>
    <DashboardLayout area="vendor" title="Problems">
        <div v-if="total" class="max-w-4xl space-y-5">
            <nav aria-label="Filter problems" class="min-w-0 max-w-full">
                <ul class="tab-row scroll-cue">
                    <li v-for="t in tabs" :key="t.key" class="shrink-0">
                        <Link
                            :href="
                                route('vendor.problems.index', {
                                    tab: t.key === 'open' ? undefined : t.key,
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
                                    (t.key === 'open' || t.key === 'returns') &&
                                    counts[t.key] > 0
                                        ? 'bg-sun px-1.5 text-ink'
                                        : 'font-normal'
                                "
                                >{{
                                    (t.key === 'open' || t.key === 'returns') &&
                                    counts[t.key] > 0
                                        ? counts[t.key]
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
                        :href="route('vendor.problems.show', report.id)"
                        class="block space-y-1.5 px-4 py-4 hover:bg-board-line/40 focus-visible:bg-board-line/40 md:px-5"
                    >
                        <span
                            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
                        >
                            <span class="font-semibold"
                                >{{ report.reason }} · parcel
                                <span class="tnum">{{
                                    report.parcel
                                }}</span></span
                            >
                            <Badge :tone="problemTone[report.status]">{{
                                report.status_label
                            }}</Badge>
                        </span>
                        <span class="block text-board-muted">{{
                            report.items
                        }}</span>
                        <span class="block text-sm text-board-muted">
                            {{ report.reference }} · reported
                            {{ report.created_at }} · asks for
                            {{ report.wanted.toLowerCase() }}
                            <template v-if="report.reply_due_at">
                                ·
                                <span
                                    :class="
                                        report.overdue
                                            ? 'font-semibold text-price'
                                            : 'font-semibold text-ink'
                                    "
                                    >{{
                                        report.overdue
                                            ? 'Reply overdue'
                                            : `Reply by ${report.reply_due_at}`
                                    }}</span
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
                <p class="font-semibold">No problems reported</p>
                <p class="max-w-prose text-board-muted">
                    Shoppers can report a problem for {{ reportDays }} days
                    after you mark a parcel delivered. Reports show up here, and
                    you have {{ replyDays }} days to reply.
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>
