<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { Paginated } from '@/types';
import { problemTone, type ProblemRow } from '@/types/problems';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, PackageCheck } from 'lucide-vue-next';

/* Every problem the shopper reported, newest first. */
defineProps<{ reports: Paginated<ProblemRow> }>();
</script>

<template>
    <Head title="Your problem reports" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-12">
            <h1 class="heading text-3xl text-ink md:text-4xl">
                Problem reports
            </h1>

            <EmptyState
                v-if="!reports.data.length"
                class="mt-8"
                :icon="PackageCheck"
                title="No problems reported"
                body="If a parcel arrives damaged, wrong or incomplete, report it from your order page within 7 days of delivery."
                :action-href="route('account.orders.index')"
                action-label="Your orders"
            />

            <template v-else>
                <ul class="card mt-6 divide-y divide-dashed divide-line">
                    <li v-for="report in reports.data" :key="report.id">
                        <Link
                            :href="route('account.problems.show', report.id)"
                            class="flex items-center gap-3 px-4 py-4 hover:bg-tile"
                        >
                            <div class="min-w-0 flex-1 space-y-1">
                                <p class="font-semibold leading-snug">
                                    {{ report.reason }} ·
                                    {{ report.store_name }}
                                </p>
                                <p class="text-sm text-muted">
                                    Parcel {{ report.parcel }} · reported
                                    {{ report.created_at }} ·
                                    {{ report.reference }}
                                </p>
                            </div>
                            <Badge :tone="problemTone[report.status]">{{
                                report.status_label
                            }}</Badge>
                            <ChevronRight
                                class="h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
                <Pagination class="mt-6" :page="reports" noun="reports" />
            </template>
        </div>
    </StorefrontLayout>
</template>
