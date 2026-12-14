<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { statusTone } from '@/orderStatus';
import type { Paginated } from '@/types';
import type { OrderSummary } from '@/types/account';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Package } from 'lucide-vue-next';

/*
 * The shopper's orders, newest first: one row per checkout, with each
 * stall's status, since every stall ships separately.
 */
defineProps<{ orders: Paginated<OrderSummary> }>();
</script>

<template>
    <Head title="Your orders" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-12">
            <h1 class="sign text-4xl md:text-5xl">Your orders</h1>

            <EmptyState
                v-if="!orders.data.length"
                class="mt-8"
                :icon="Package"
                title="No orders yet"
                body="When you place an order, it shows up here with each stall’s progress, from packing to delivery."
                :action-href="route('products.index')"
                action-label="Browse the stalls"
            />

            <template v-else>
                <ul class="mt-6 space-y-4">
                    <li v-for="order in orders.data" :key="order.number">
                        <Link
                            :href="route('account.orders.show', order.number)"
                            class="board group flex items-center gap-4 px-4 py-4 hover:bg-board-line/40"
                        >
                            <div class="min-w-0 flex-1 space-y-2">
                                <div
                                    class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1"
                                >
                                    <h2
                                        class="sign text-xl group-hover:underline"
                                    >
                                        Order
                                        <span class="tnum">{{
                                            order.number
                                        }}</span>
                                    </h2>
                                    <Price
                                        :cents="order.total_cents"
                                        class="font-semibold"
                                    />
                                </div>
                                <p class="text-sm text-board-muted">
                                    {{ order.placed_at }} ·
                                    {{ order.item_count }}
                                    {{
                                        order.item_count === 1
                                            ? 'item'
                                            : 'items'
                                    }}
                                </p>
                                <ul class="flex flex-wrap gap-x-4 gap-y-2">
                                    <li
                                        v-for="stall in order.stalls"
                                        :key="stall.name"
                                        class="flex flex-wrap items-center gap-2 text-sm"
                                    >
                                        <span class="font-semibold">{{
                                            stall.name
                                        }}</span>
                                        <Badge
                                            :tone="statusTone[stall.status]"
                                            >{{ stall.status_label }}</Badge
                                        >
                                    </li>
                                </ul>
                            </div>
                            <ChevronRight
                                class="h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
                <Pagination class="mt-6" :page="orders" noun="orders" />
            </template>
        </div>
    </StorefrontLayout>
</template>
