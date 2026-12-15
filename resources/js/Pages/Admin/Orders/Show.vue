<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Price from '@/Components/Price.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { statusTone } from '@/orderStatus';
import { manilaDate, type AdminOrderDetail } from '@/types/admin';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Banknote, ImageOff, Truck } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * One order, for staff: who bought, where it goes, and every stall's parcel
 * with its items, step history, courier and any cancel reason. Read-only:
 * the stalls move parcels along, so there are no actions here.
 */
const props = defineProps<{ order: AdminOrderDetail }>();

const parcels = computed(() => props.order.parcels.length);
</script>

<template>
    <Head :title="`Order ${order.number} · Admin`" />

    <DashboardLayout area="admin" :title="`Order ${order.number}`">
        <template #actions>
            <Link
                :href="route('admin.orders.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                All orders
            </Link>
        </template>

        <div class="max-w-5xl space-y-8">
            <p class="text-board-muted">
                Placed {{ manilaDate(order.placed_at, true) }} ·
                {{ order.payment_label }} · {{ parcels }}
                {{ parcels === 1 ? 'parcel' : 'parcels' }}
            </p>

            <div class="grid gap-8 lg:grid-cols-3">
                <!-- One section per stall's parcel. -->
                <div class="min-w-0 space-y-6 lg:col-span-2">
                    <h2 class="sr-only">Parcels, by stall</h2>
                    <section
                        v-for="parcel in order.parcels"
                        :key="parcel.number"
                        :aria-labelledby="`parcel-${parcel.number}`"
                        class="border border-board-line"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 border-b border-board-line px-4 py-3"
                        >
                            <div class="min-w-0">
                                <h3
                                    :id="`parcel-${parcel.number}`"
                                    class="text-lg font-semibold"
                                >
                                    <Link
                                        :href="
                                            route(
                                                'admin.stores.show',
                                                parcel.store.id,
                                            )
                                        "
                                        class="underline-offset-4 hover:underline"
                                        >{{ parcel.store.name }}</Link
                                    >
                                </h3>
                                <p class="text-sm text-board-muted">
                                    <span class="tnum">{{
                                        parcel.number
                                    }}</span><template
                                        v-if="parcel.store.stall"
                                    >
                                        · Stall
                                        {{ parcel.store.stall }}</template
                                    >
                                </p>
                            </div>
                            <Badge :tone="statusTone[parcel.status]">{{
                                parcel.status_label
                            }}</Badge>
                        </div>

                        <div class="grid gap-6 px-4 py-4 md:grid-cols-3">
                            <div class="min-w-0 space-y-4 md:col-span-2">
                                <p
                                    v-if="parcel.courier"
                                    class="flex items-start gap-2"
                                >
                                    <Truck
                                        class="mt-0.5 h-5 w-5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span>
                                        {{ parcel.courier }} · Tracking number
                                        <span
                                            class="tnum select-all whitespace-nowrap font-semibold"
                                            >{{ parcel.tracking_number }}</span
                                        >
                                    </span>
                                </p>
                                <div
                                    v-if="parcel.status === 'cancelled'"
                                    class="space-y-1"
                                >
                                    <p class="font-semibold">
                                        The stall’s reason for cancelling
                                    </p>
                                    <p
                                        class="whitespace-pre-line text-board-muted"
                                    >
                                        “{{ parcel.cancel_reason }}”
                                    </p>
                                </div>

                                <ul
                                    class="divide-y divide-board-line border border-board-line"
                                >
                                    <li
                                        v-for="item in parcel.items"
                                        :key="item.id"
                                        class="flex items-center gap-3 px-3 py-2.5"
                                    >
                                        <img
                                            v-if="item.image_url"
                                            :src="item.image_url"
                                            alt=""
                                            width="40"
                                            height="40"
                                            loading="lazy"
                                            class="h-10 w-10 shrink-0 border border-board-line object-cover"
                                        />
                                        <span
                                            v-else
                                            class="flex h-10 w-10 shrink-0 items-center justify-center border border-dashed border-board-muted text-board-muted"
                                        >
                                            <ImageOff
                                                class="h-4 w-4"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p
                                                class="font-semibold leading-snug"
                                            >
                                                {{ item.name }}
                                            </p>
                                            <p class="text-sm text-board-muted">
                                                <template v-if="item.sku"
                                                    >SKU {{ item.sku }} ·
                                                </template>
                                                {{ item.quantity }} ×
                                                <Price
                                                    :cents="
                                                        item.unit_price_cents
                                                    "
                                                />
                                            </p>
                                        </div>
                                        <Price
                                            :cents="item.line_cents"
                                            class="shrink-0 font-semibold"
                                        />
                                    </li>
                                </ul>

                                <dl class="space-y-1">
                                    <div class="flex justify-between gap-4">
                                        <dt>Shipping</dt>
                                        <dd>
                                            <span
                                                v-if="
                                                    parcel.shipping_cents === 0
                                                "
                                                >Free</span
                                            >
                                            <Price
                                                v-else
                                                :cents="parcel.shipping_cents"
                                            />
                                        </dd>
                                    </div>
                                    <div
                                        class="flex items-center justify-between gap-4 border-t border-board-line pt-1 font-semibold"
                                    >
                                        <dt class="flex items-center gap-2">
                                            <Banknote
                                                class="h-4 w-4"
                                                aria-hidden="true"
                                            />
                                            {{
                                                parcel.status === 'cancelled'
                                                    ? order.paid_online
                                                        ? 'Refunded'
                                                        : 'Not charged'
                                                    : order.paid_online
                                                      ? 'Paid online'
                                                      : parcel.status ===
                                                          'delivered'
                                                        ? 'Collected on delivery'
                                                        : 'Courier collects'
                                            }}
                                        </dt>
                                        <dd>
                                            <Price
                                                :cents="parcel.total_cents"
                                            />
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="space-y-3">
                                <h4 class="font-semibold">History</h4>
                                <ol
                                    class="space-y-3 border-l-2 border-board-line pl-4"
                                >
                                    <li
                                        v-for="entry in parcel.timeline"
                                        :key="entry.step"
                                    >
                                        <p class="font-semibold">
                                            {{ entry.label }}
                                        </p>
                                        <p class="text-sm text-board-muted">
                                            {{ manilaDate(entry.at, true) }}
                                        </p>
                                    </li>
                                </ol>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="space-y-8">
                    <section
                        aria-labelledby="shopper-heading"
                        class="space-y-2"
                    >
                        <h2 id="shopper-heading" class="text-lg font-semibold">
                            Shopper
                        </h2>
                        <p v-if="order.shopper">
                            <span class="block font-semibold">{{
                                order.shopper.name
                            }}</span>
                            <a
                                :href="`mailto:${order.shopper.email}`"
                                class="break-all underline-offset-4 hover:underline"
                                >{{ order.shopper.email }}</a
                            >
                        </p>
                        <p v-else class="text-board-muted">
                            Deleted their account. The delivery copy below is
                            kept for the stalls.
                        </p>
                    </section>

                    <section
                        aria-labelledby="deliver-heading"
                        class="space-y-2"
                    >
                        <h2 id="deliver-heading" class="text-lg font-semibold">
                            Delivering to
                        </h2>
                        <address class="not-italic leading-relaxed">
                            <span class="block font-semibold">{{
                                order.delivery.recipient_name
                            }}</span>
                            <span class="tnum block">{{
                                order.delivery.phone
                            }}</span>
                            <span
                                v-for="line in order.delivery.lines"
                                :key="line"
                                class="block"
                                >{{ line }}</span
                            >
                            <span class="block">{{
                                order.delivery.region
                            }}</span>
                        </address>
                    </section>

                    <section aria-labelledby="total-heading" class="space-y-2">
                        <h2 id="total-heading" class="text-lg font-semibold">
                            Total
                        </h2>
                        <dl class="space-y-1">
                            <div class="flex justify-between gap-4">
                                <dt>Items</dt>
                                <dd><Price :cents="order.items_cents" /></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt>Shipping</dt>
                                <dd>
                                    <Price :cents="order.shipping_cents" />
                                </dd>
                            </div>
                            <div
                                class="flex justify-between gap-4 border-t border-board-line pt-1 font-semibold"
                            >
                                <dt>Order total</dt>
                                <dd><Price :cents="order.total_cents" /></dd>
                            </div>
                        </dl>
                        <p class="text-sm text-board-muted">
                            As placed.
                            {{
                                order.paid_online
                                    ? 'Cancelled parcels are refunded.'
                                    : 'Cancelled parcels aren’t charged.'
                            }}
                        </p>
                    </section>
                </aside>
            </div>
        </div>
    </DashboardLayout>
</template>
