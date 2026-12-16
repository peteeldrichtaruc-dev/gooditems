<script setup lang="ts">
import Button from '@/Components/Button.vue';
import CodLimitMeter from '@/Components/CodLimitMeter.vue';
import Price from '@/Components/Price.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { VendorDashboardProps } from '@/types/vendor';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Circle,
    CircleCheck,
    ExternalLink,
    Package,
} from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Seller home: the stall at a glance, orders to act on, what's left to set
 * up, earnings and products.
 */
const props = defineProps<VendorDashboardProps>();

const orderFigures = computed(() => [
    { status: 'pending', label: 'New', count: props.orders.new },
    { status: 'processing', label: 'Packing', count: props.orders.packing },
    { status: 'shipped', label: 'On the way', count: props.orders.shipped },
]);

const remaining = computed(
    () => props.checklist.filter((item) => !item.done).length,
);
</script>

<template>
    <Head title="Seller dashboard" />

    <DashboardLayout area="vendor" title="Dashboard">
        <template #actions>
            <Link
                :href="route('stores.show', store.slug)"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                See your store page
                <ExternalLink class="h-4 w-4" aria-hidden="true" />
            </Link>
        </template>

        <div class="max-w-4xl space-y-10">
            <section
                aria-labelledby="stall-heading"
                class="flex flex-wrap items-center gap-5"
            >
                <img
                    v-if="store.logo_url"
                    :src="store.logo_url"
                    :alt="`${store.name} logo`"
                    width="64"
                    height="64"
                    class="h-16 w-16 border border-board-line object-cover"
                />
                <div>
                    <h2 id="stall-heading" class="text-lg font-semibold">
                        {{ store.name }}
                    </h2>
                    <p class="text-board-muted">
                        <span class="tnum">Stall {{ store.stall_number }}</span>
                        · {{ store.town }} ·
                        <template v-if="store.shipping_fee_cents !== null">
                            Shipping
                            <Price :cents="store.shipping_fee_cents" />
                            per order
                        </template>
                        <template v-else>No shipping fee set</template>
                    </p>
                </div>
            </section>

            <section aria-labelledby="orders-heading" class="space-y-3">
                <div
                    class="flex flex-wrap items-baseline justify-between gap-3"
                >
                    <h2 id="orders-heading" class="text-lg font-semibold">
                        Orders
                    </h2>
                    <Link
                        :href="route('vendor.orders.index')"
                        class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
                    >
                        All orders
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
                <ul
                    class="grid grid-cols-3 divide-x divide-board-line border border-board-line"
                >
                    <li v-for="figure in orderFigures" :key="figure.status">
                        <Link
                            :href="
                                route('vendor.orders.index', {
                                    status: figure.status,
                                })
                            "
                            class="block h-full px-5 py-4 transition-colors duration-feedback ease-market hover:bg-board-line/50"
                        >
                            <span class="block text-board-muted">{{
                                figure.label
                            }}</span>
                            <span class="tnum block text-2xl font-semibold">{{
                                figure.count
                            }}</span>
                        </Link>
                    </li>
                </ul>
            </section>

            <section aria-labelledby="earnings-heading" class="space-y-3">
                <div
                    class="flex flex-wrap items-baseline justify-between gap-3"
                >
                    <h2 id="earnings-heading" class="text-lg font-semibold">
                        Earnings
                    </h2>
                    <Link
                        :href="route('vendor.earnings.index')"
                        class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
                    >
                        All earnings
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
                <dl
                    class="grid grid-cols-2 divide-x divide-board-line border border-board-line"
                >
                    <div class="px-5 py-4">
                        <dt class="text-board-muted">
                            {{
                                earnings.balance_cents < 0
                                    ? 'You owe Gooditems'
                                    : 'Available to pay out'
                            }}
                        </dt>
                        <dd
                            class="tnum text-2xl font-semibold"
                            :class="{
                                'text-price': earnings.balance_cents < 0,
                            }"
                        >
                            <Price :cents="Math.abs(earnings.balance_cents)" />
                        </dd>
                    </div>
                    <div class="px-5 py-4">
                        <dt class="text-board-muted">Pending delivery</dt>
                        <dd class="tnum text-2xl font-semibold">
                            <Price :cents="earnings.pending_cents" />
                        </dd>
                    </div>
                </dl>
                <CodLimitMeter
                    v-if="earnings.balance_cents < 0"
                    :owed-cents="-earnings.balance_cents"
                    :limit-cents="codLimit.limit_cents"
                    :blocked="codLimit.blocked"
                />
            </section>

            <section aria-labelledby="setup-heading" class="space-y-3">
                <h2 id="setup-heading" class="text-lg font-semibold">
                    {{
                        remaining === 0
                            ? 'Your store is set up'
                            : `Finish setting up · ${remaining} left`
                    }}
                </h2>
                <ul class="divide-y divide-board-line border border-board-line">
                    <li v-for="item in checklist" :key="item.key">
                        <Link
                            :href="
                                item.key === 'product'
                                    ? route('vendor.products.create')
                                    : route('vendor.store.edit')
                            "
                            class="flex min-h-14 items-center gap-3 px-5 py-3 transition-colors duration-feedback ease-market hover:bg-board-line/50"
                        >
                            <CircleCheck
                                v-if="item.done"
                                class="h-5 w-5 shrink-0 text-tarp"
                                aria-hidden="true"
                            />
                            <Circle
                                v-else
                                class="h-5 w-5 shrink-0 text-board-muted"
                                aria-hidden="true"
                            />
                            <span
                                class="flex-1"
                                :class="
                                    item.done
                                        ? 'text-board-muted line-through'
                                        : 'font-semibold'
                                "
                            >
                                {{ item.label }}
                                <span class="sr-only">{{
                                    item.done ? '(done)' : '(to do)'
                                }}</span>
                            </span>
                            <ArrowRight
                                v-if="!item.done"
                                class="h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
            </section>

            <section aria-labelledby="products-heading" class="space-y-3">
                <div
                    class="flex flex-wrap items-baseline justify-between gap-3"
                >
                    <h2 id="products-heading" class="text-lg font-semibold">
                        Products
                    </h2>
                    <Link
                        v-if="products.total"
                        :href="route('vendor.products.index')"
                        class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
                    >
                        All products
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
                <dl
                    v-if="products.total"
                    class="grid grid-cols-3 divide-x divide-board-line border border-board-line"
                >
                    <div class="px-5 py-4">
                        <dt class="text-board-muted">Published</dt>
                        <dd class="tnum text-2xl font-semibold">
                            {{ products.published }}
                        </dd>
                    </div>
                    <div class="px-5 py-4">
                        <dt class="text-board-muted">Drafts</dt>
                        <dd class="tnum text-2xl font-semibold">
                            {{ products.drafts }}
                        </dd>
                    </div>
                    <div class="px-5 py-4">
                        <dt class="text-board-muted">Sold out</dt>
                        <dd class="tnum text-2xl font-semibold">
                            {{ products.sold_out }}
                        </dd>
                    </div>
                </dl>
                <div
                    v-else
                    class="flex flex-wrap items-start gap-4 border border-board-line px-5 py-6"
                >
                    <Package
                        class="mt-0.5 h-6 w-6 shrink-0 text-board-muted"
                        stroke-width="1.75"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="font-semibold">No products yet</p>
                        <p class="max-w-prose text-board-muted">
                            Add your first product with photos, a price and
                            stock. Save it as a draft until it’s ready.
                        </p>
                    </div>
                    <Button size="sm" :href="route('vendor.products.create')">
                        Add a product
                    </Button>
                </div>
            </section>
        </div>
    </DashboardLayout>
</template>
