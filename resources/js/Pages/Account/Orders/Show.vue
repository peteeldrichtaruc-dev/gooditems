<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { parcelProgress, shortManilaDate, statusTone } from '@/orderStatus';
import type { OrderDetail } from '@/types/account';
import { Head, Link } from '@inertiajs/vue3';
import { Banknote, CircleCheck, MapPin, Phone, Truck } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

/*
 * One order: the confirmation right after placing (justPlaced), and the
 * order's page any time later. Each stall's parcel is its own board with
 * its status and the amount to pay that courier.
 */
const props = defineProps<{
    order: OrderDetail;
    justPlaced: boolean;
}>();

const tones = ['kraft', 'tarp', 'sun', 'price'] as const;
const parcels = computed(() => props.order.sub_orders.length);

const progressFor = (sub: OrderDetail['sub_orders'][number]) =>
    parcelProgress(sub.timeline);

// The confirmation is news: move focus to it so it's read first.
const heading = ref<HTMLElement | null>(null);
onMounted(() => {
    if (props.justPlaced) heading.value?.focus();
});
</script>

<template>
    <Head :title="justPlaced ? 'Order placed' : `Order ${order.number}`" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-market px-4 py-8 md:px-6 md:py-12">
            <Link
                :href="route('account.orders.index')"
                class="text-link text-kraft-ink"
                >Your orders</Link
            >

            <!-- Right after placing: the thank-you board. -->
            <section
                v-if="justPlaced"
                class="board mt-4"
                aria-labelledby="placed-title"
            >
                <div class="awning" aria-hidden="true" />
                <div class="space-y-3 px-4 py-5 md:px-6">
                    <h1
                        id="placed-title"
                        ref="heading"
                        tabindex="-1"
                        class="sign flex items-center gap-3 text-4xl focus:outline-none md:text-5xl"
                    >
                        <CircleCheck
                            class="h-8 w-8 shrink-0 text-tarp md:h-10 md:w-10"
                            aria-hidden="true"
                        />
                        Your order is placed
                    </h1>
                    <p class="text-lg">
                        Order
                        <span class="tnum font-semibold">{{
                            order.number
                        }}</span>
                        is with
                        {{ parcels === 1 ? 'the stall' : `${parcels} stalls` }}.
                        We emailed the details to
                        <span class="font-semibold">{{ order.email }}</span>.
                    </p>
                    <ul class="space-y-2 leading-relaxed">
                        <li class="flex items-start gap-2">
                            <Truck
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span>{{
                                parcels === 1
                                    ? 'The stall packs and ships your parcel. This page shows its progress.'
                                    : 'Each stall packs and ships its own parcel, so they may arrive on different days. This page shows each one’s progress.'
                            }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <Banknote
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >Pay each courier in cash when the parcel
                                arrives: the amounts are below.</span
                            >
                        </li>
                    </ul>
                    <Link
                        :href="route('products.index')"
                        class="text-link inline-block font-semibold"
                        >Keep shopping</Link
                    >
                </div>
            </section>

            <div
                class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2"
                :class="justPlaced ? 'mt-10' : 'mt-3'"
            >
                <component
                    :is="justPlaced ? 'p' : 'h1'"
                    class="sign"
                    :class="justPlaced ? 'text-3xl' : 'text-4xl md:text-5xl'"
                >
                    Order <span class="tnum">{{ order.number }}</span>
                </component>
                <p class="text-kraft-ink">
                    Placed {{ order.placed_at }} · {{ order.payment }}
                </p>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-8">
                <!-- One board per stall's parcel. -->
                <div class="min-w-0 space-y-5 lg:col-span-2">
                    <h2 class="sr-only">Parcels, by stall</h2>
                    <section
                        v-for="sub in order.sub_orders"
                        :key="sub.number"
                        class="board"
                        :aria-labelledby="`parcel-${sub.number}`"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 border-b-2 border-ink px-4 py-3"
                        >
                            <div class="min-w-0">
                                <h3
                                    :id="`parcel-${sub.number}`"
                                    class="sign text-xl"
                                >
                                    <Link
                                        :href="
                                            route('stores.show', sub.store.slug)
                                        "
                                        class="hover:underline"
                                        >{{ sub.store.name }}</Link
                                    >
                                </h3>
                                <p class="text-sm text-board-muted">
                                    <span class="tnum">{{
                                        sub.number
                                    }}</span><template v-if="sub.store.stall">
                                        · Stall {{ sub.store.stall }}</template
                                    >
                                </p>
                            </div>
                            <Badge :tone="statusTone[sub.status]">{{
                                sub.status_label
                            }}</Badge>
                        </div>
                        <div
                            class="space-y-3 border-b border-dashed border-board-line px-4 py-3"
                        >
                            <ol
                                class="grid gap-2 text-sm"
                                :class="
                                    progressFor(sub).length === 4
                                        ? 'grid-cols-4'
                                        : progressFor(sub).length === 3
                                          ? 'grid-cols-3'
                                          : 'grid-cols-2'
                                "
                                :aria-label="`Progress of parcel ${sub.number}`"
                            >
                                <li
                                    v-for="step in progressFor(sub)"
                                    :key="step.step"
                                    class="border-t-4 pt-1.5"
                                    :class="
                                        step.step === 'cancelled'
                                            ? 'border-board-muted'
                                            : step.at
                                              ? 'border-tarp'
                                              : 'border-board-line text-board-muted'
                                    "
                                >
                                    <span class="block font-semibold">{{
                                        step.label
                                    }}</span>
                                    <span class="tnum block">
                                        <template v-if="step.at">{{
                                            shortManilaDate(step.at)
                                        }}</template>
                                        <template v-else
                                            >—<span class="sr-only">
                                                not yet</span
                                            ></template
                                        >
                                    </span>
                                </li>
                            </ol>
                            <p
                                v-if="sub.courier && sub.status !== 'cancelled'"
                                class="flex items-start gap-2"
                            >
                                <Truck
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>
                                    With {{ sub.courier }} · Tracking number
                                    <span
                                        class="tnum select-all whitespace-nowrap font-semibold"
                                        >{{ sub.tracking_number }}</span
                                    >
                                </span>
                            </p>
                            <div
                                v-if="sub.status === 'cancelled'"
                                class="space-y-1"
                            >
                                <p class="font-semibold">
                                    The stall couldn’t send this parcel. You
                                    weren’t charged.
                                </p>
                                <p
                                    v-if="sub.cancel_reason"
                                    class="whitespace-pre-line text-board-muted"
                                >
                                    “{{ sub.cancel_reason }}”
                                </p>
                            </div>
                        </div>
                        <ul class="divide-y divide-dashed divide-board-line">
                            <li
                                v-for="(item, i) in sub.items"
                                :key="item.id"
                                class="flex items-center gap-3 px-4 py-3"
                            >
                                <div class="w-12 shrink-0 border-2 border-ink">
                                    <ProductImage
                                        :src="item.image_url"
                                        :alt="item.name"
                                        :icon="categoryIcon(item.category_icon)"
                                        :tone="tones[i % tones.length]"
                                    />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <Link
                                        v-if="item.slug"
                                        :href="
                                            route('products.show', item.slug)
                                        "
                                        class="font-semibold leading-snug hover:underline"
                                        >{{ item.name }}</Link
                                    >
                                    <p
                                        v-else
                                        class="font-semibold leading-snug"
                                    >
                                        {{ item.name }}
                                    </p>
                                    <p class="text-sm text-board-muted">
                                        {{ item.quantity }} ×
                                        <Price :cents="item.unit_price_cents" />
                                    </p>
                                </div>
                                <Price
                                    :cents="item.line_cents"
                                    class="font-semibold"
                                />
                            </li>
                        </ul>
                        <dl class="space-y-1 border-t-2 border-ink px-4 py-3">
                            <div class="flex justify-between gap-4">
                                <dt>Shipping</dt>
                                <dd>
                                    <span
                                        v-if="sub.shipping_cents === 0"
                                        class="font-semibold"
                                        >Free</span
                                    >
                                    <Price v-else :cents="sub.shipping_cents" />
                                </dd>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 font-semibold"
                            >
                                <dt class="flex items-center gap-2">
                                    <Banknote
                                        class="h-4 w-4"
                                        aria-hidden="true"
                                    />
                                    {{
                                        sub.status === 'delivered'
                                            ? 'Paid on delivery'
                                            : sub.status === 'cancelled'
                                              ? 'Not charged'
                                              : 'Pay when this parcel arrives'
                                    }}
                                </dt>
                                <dd>
                                    <Price :cents="sub.total_cents" />
                                </dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <!-- Delivery and the total. -->
                <aside class="space-y-5 lg:sticky lg:top-6">
                    <section class="board" aria-labelledby="deliver-title">
                        <h2
                            id="deliver-title"
                            class="sign border-b-2 border-ink px-4 py-3 text-2xl"
                        >
                            Delivering to
                        </h2>
                        <div class="space-y-2 px-4 py-4">
                            <p class="font-semibold">
                                {{ order.delivery.recipient_name }}
                            </p>
                            <p class="flex items-center gap-2">
                                <Phone
                                    class="h-4 w-4 shrink-0 text-board-muted"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">Mobile: </span>
                                <span class="tnum">{{
                                    order.delivery.phone
                                }}</span>
                            </p>
                            <address
                                class="flex items-start gap-2 not-italic leading-relaxed"
                            >
                                <MapPin
                                    class="mt-1 h-4 w-4 shrink-0 text-board-muted"
                                    aria-hidden="true"
                                />
                                <span>
                                    <span
                                        v-for="line in order.delivery.lines"
                                        :key="line"
                                        class="block"
                                        >{{ line }}</span
                                    >
                                    <span class="block text-board-muted">{{
                                        order.delivery.region
                                    }}</span>
                                </span>
                            </address>
                        </div>
                    </section>

                    <section class="board" aria-labelledby="total-title">
                        <h2
                            id="total-title"
                            class="sign border-b-2 border-ink px-4 py-3 text-2xl"
                        >
                            Total
                        </h2>
                        <dl class="space-y-1 px-4 py-4">
                            <div class="flex justify-between gap-4">
                                <dt>Items</dt>
                                <dd><Price :cents="order.items_cents" /></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt>
                                    Shipping ({{ parcels }}
                                    {{ parcels === 1 ? 'stall' : 'stalls' }})
                                </dt>
                                <dd>
                                    <Price :cents="order.shipping_cents" />
                                </dd>
                            </div>
                            <div
                                class="flex items-baseline justify-between gap-4 border-t border-dashed border-board-line pt-3"
                            >
                                <dt class="sign text-2xl">Total</dt>
                                <dd>
                                    <Price
                                        :cents="order.total_cents"
                                        class="font-sign text-3xl font-extrabold text-price"
                                    />
                                </dd>
                            </div>
                        </dl>
                        <p
                            class="border-t-2 border-ink px-4 py-3 text-sm leading-relaxed text-board-muted"
                        >
                            Cash on Delivery: paid to each courier, parcel by
                            parcel.
                        </p>
                    </section>
                </aside>
            </div>
        </div>
    </StorefrontLayout>
</template>
