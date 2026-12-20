<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StarRating from '@/Components/StarRating.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import {
    manilaTime,
    parcelProgress,
    shortManilaDate,
    statusTone,
} from '@/orderStatus';
import type { OrderDetail } from '@/types/account';
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import {
    Banknote,
    CircleCheck,
    CircleX,
    Clock,
    CreditCard,
    LoaderCircle,
    MapPin,
    MessageSquareWarning,
    Phone,
    Star,
    Truck,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

const numberCopied = ref(false);
let numberTimer: ReturnType<typeof setTimeout> | undefined;

/** Copies the order number for support requests. Runs on click only, so it is SSR-safe. */
async function copyNumber() {
    try {
        await navigator.clipboard.writeText(props.order.number);
        numberCopied.value = true;
        clearTimeout(numberTimer);
        numberTimer = setTimeout(() => (numberCopied.value = false), 2000);
    } catch {
        // Clipboard access can be blocked; the number is still on the page.
    }
}

/*
 * One order: the confirmation right after placing (justPlaced), and the
 * order's page any time later. Each stall's parcel is its own board with
 * its status and the amount to pay that courier.
 *
 * Online orders: until PayMongo confirms the payment to the server, the page
 * says so. Back from PayMongo ("done"), it checks every few seconds and turns
 * into the confirmation once paid; otherwise it offers Pay now while the
 * items are held. The return trip alone never marks anything paid.
 */
const props = defineProps<{
    order: OrderDetail;
    justPlaced: boolean;
    returnedFrom: 'done' | 'cancelled' | null;
}>();

const online = computed(() => props.order.payment_method === 'online');
const paidOnline = computed(
    () => online.value && props.order.payment_status === 'paid',
);
const placed = computed(
    () =>
        props.justPlaced ||
        (props.returnedFrom === 'done' &&
            props.order.payment_status === 'paid'),
);

// Back from PayMongo: wait for the webhook, checking every 3 seconds for up
// to 2 minutes.
const POLL_MS = 3000;
const POLL_LIMIT = 40;
const polls = ref(0);
const timedOut = ref(false);
const confirming = computed(
    () =>
        props.order.awaiting_payment &&
        props.returnedFrom === 'done' &&
        !timedOut.value,
);
const { start, stop } = usePoll(
    POLL_MS,
    {
        only: ['order'],
        onFinish: () => {
            polls.value++;
            if (polls.value >= POLL_LIMIT && props.order.awaiting_payment) {
                timedOut.value = true;
                stop();
            }
        },
    },
    { autoStart: false },
);
watch(
    () => props.order.awaiting_payment,
    (waiting) => {
        if (!waiting) {
            stop();
            heading.value?.focus();
        }
    },
);

const payForm = useForm({});
const pay = () => {
    if (payForm.processing) return;
    payForm.post(route('account.orders.pay', props.order.number));
};
const checkAgain = () => {
    timedOut.value = false;
    polls.value = 0;
    router.reload({ only: ['order'], onFinish: () => start() });
};

const parcelPayLabel = (sub: OrderDetail['sub_orders'][number]) => {
    const status = sub.status;
    if (sub.refunded) return 'Refunded';
    if (status === 'cancelled') return 'Not charged';
    if (online.value) return paidOnline.value ? 'Paid online' : 'To pay online';
    return status === 'delivered'
        ? 'Paid on delivery'
        : 'Pay when this parcel arrives';
};

const tones = ['kraft', 'tarp', 'sun', 'price'] as const;
const parcels = computed(() => props.order.sub_orders.length);

const progressFor = (sub: OrderDetail['sub_orders'][number]) =>
    parcelProgress(sub.timeline);

// The confirmation is news: move focus to it so it's read first.
const heading = ref<HTMLElement | null>(null);
onMounted(() => {
    if (placed.value) heading.value?.focus();
    if (confirming.value) start();
});
</script>

<template>
    <Head :title="placed ? 'Order placed' : `Order ${order.number}`" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-market px-4 py-8 md:px-6 md:py-12">
            <Link
                :href="route('account.orders.index')"
                class="text-link text-kraft-ink"
                >Your orders</Link
            >

            <!-- Right after placing: the thank-you board. -->
            <section
                v-if="placed"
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
                        <span
                            class="inline-flex flex-wrap items-center gap-2 bg-board-line px-2 py-0.5"
                        >
                            <span class="tnum font-semibold">{{
                                order.number
                            }}</span>
                            <button
                                type="button"
                                :aria-label="`Copy order number ${order.number}`"
                                class="text-link text-sm font-semibold underline underline-offset-4 hover:no-underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                @click="copyNumber"
                            >
                                {{ numberCopied ? 'Copied' : 'Copy' }}
                            </button>
                        </span>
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
                            <span v-if="paidOnline"
                                >{{ order.payment }}. There’s nothing to pay
                                when the parcels arrive.</span
                            >
                            <span v-else
                                >Pay each courier in cash when the parcel
                                arrives: the amounts are below.</span
                            >
                        </li>
                    </ul>
                    <Button
                        :href="route('products.index')"
                        variant="secondary"
                        class="mt-4 w-full sm:w-auto"
                        >Keep shopping</Button
                    >
                </div>
            </section>

            <!-- Online orders not paid (yet). -->
            <section
                v-if="
                    order.awaiting_payment || order.payment_status === 'failed'
                "
                class="board mt-4"
                aria-labelledby="pay-title"
            >
                <div aria-live="polite" class="space-y-3 px-4 py-5 md:px-6">
                    <template v-if="confirming">
                        <h1
                            id="pay-title"
                            ref="heading"
                            tabindex="-1"
                            class="sign flex items-center gap-3 text-3xl focus:outline-none md:text-4xl"
                        >
                            <LoaderCircle
                                class="h-7 w-7 shrink-0 text-tarp motion-safe:animate-spin"
                                aria-hidden="true"
                            />
                            Confirming your payment…
                        </h1>
                        <p class="leading-relaxed">
                            We’re waiting for PayMongo to confirm it. This
                            usually takes a few seconds, and this page updates
                            by itself. You can also leave: we’ll email
                            {{ order.email }} once it’s confirmed.
                        </p>
                    </template>
                    <template v-else-if="order.awaiting_payment && timedOut">
                        <h1
                            id="pay-title"
                            class="sign flex items-center gap-3 text-3xl md:text-4xl"
                        >
                            <Clock
                                class="h-7 w-7 shrink-0 text-kraft-ink"
                                aria-hidden="true"
                            />
                            Still waiting for PayMongo
                        </h1>
                        <p class="leading-relaxed">
                            If you paid, there’s nothing more to do: we’ll email
                            {{ order.email }} once it’s confirmed. Your items
                            stay held until
                            <span class="tnum font-semibold">{{
                                order.payment_expires_at
                                    ? manilaTime(order.payment_expires_at)
                                    : ''
                            }}</span>.
                        </p>
                        <Button variant="secondary" @click="checkAgain"
                            >Check again</Button
                        >
                    </template>
                    <template v-else-if="order.awaiting_payment">
                        <h1
                            id="pay-title"
                            class="sign flex items-center gap-3 text-3xl md:text-4xl"
                        >
                            <CreditCard
                                class="h-7 w-7 shrink-0 text-kraft-ink"
                                aria-hidden="true"
                            />
                            {{
                                returnedFrom === 'cancelled'
                                    ? 'Payment not finished'
                                    : 'Not paid yet'
                            }}
                        </h1>
                        <template v-if="order.can_pay">
                            <p class="leading-relaxed">
                                We’re holding your items until
                                <span class="tnum font-semibold">{{
                                    order.payment_expires_at
                                        ? manilaTime(order.payment_expires_at)
                                        : ''
                                }}</span>. Pay with
                                {{ $page.props.onlinePayment.summary }} to send
                                your order to
                                {{
                                    parcels === 1 ? 'the stall' : 'the stalls'
                                }}.
                            </p>
                            <Button
                                :loading="payForm.processing"
                                loading-label="Opening payment…"
                                @click="pay"
                            >
                                Pay now ·
                                <Price :cents="order.total_cents" />
                            </Button>
                        </template>
                        <p v-else class="leading-relaxed">
                            The time to pay has run out, so your items are going
                            back on sale. Nothing was charged.
                        </p>
                    </template>
                    <template v-else>
                        <h1
                            id="pay-title"
                            class="sign flex items-center gap-3 text-3xl md:text-4xl"
                        >
                            <CircleX
                                class="h-7 w-7 shrink-0 text-price"
                                aria-hidden="true"
                            />
                            Not paid in time
                        </h1>
                        <p class="leading-relaxed">
                            <template v-if="order.late_refund"
                                >Your payment reached us after the time to pay
                                had ended, so the order was already cancelled
                                and the items went back on sale. We’re refunding
                                all of it:
                                <Price :cents="order.total_cents" />.</template
                            ><template v-else
                                >This order wasn’t paid while we held it, so it
                                was cancelled and the items went back on sale.
                                Nothing was charged.</template
                            >
                        </p>
                        <Link
                            :href="route('products.index')"
                            class="text-link inline-block font-semibold"
                            >Shop again</Link
                        >
                    </template>
                </div>
            </section>

            <div
                class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2"
                :class="
                    placed ||
                    order.awaiting_payment ||
                    order.payment_status === 'failed'
                        ? 'mt-10'
                        : 'mt-3'
                "
            >
                <component
                    :is="
                        placed ||
                        order.awaiting_payment ||
                        order.payment_status === 'failed'
                            ? 'p'
                            : 'h1'
                    "
                    class="sign"
                    :class="placed ? 'text-3xl' : 'text-4xl md:text-5xl'"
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
                                <p
                                    v-if="order.payment_status === 'failed'"
                                    class="font-semibold"
                                >
                                    Cancelled because the order wasn’t paid in
                                    time.
                                </p>
                                <p
                                    v-else-if="sub.refunded"
                                    class="font-semibold"
                                >
                                    The stall couldn’t send this parcel, so
                                    we’re refunding
                                    <Price :cents="sub.total_cents" /> to you.
                                </p>
                                <p v-else class="font-semibold">
                                    The stall couldn’t send this parcel. You
                                    weren’t charged.
                                </p>
                                <p
                                    v-if="
                                        sub.cancel_reason &&
                                        order.payment_status !== 'failed'
                                    "
                                    class="whitespace-pre-line text-board-muted"
                                >
                                    “{{ sub.cancel_reason }}”
                                </p>
                            </div>
                            <Link
                                v-if="sub.problem"
                                :href="
                                    route(
                                        'account.problems.show',
                                        sub.problem.id,
                                    )
                                "
                                class="flex min-h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
                            >
                                <MessageSquareWarning
                                    class="h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                {{ sub.problem.reason }}:
                                {{ sub.problem.status_label }}
                            </Link>
                            <Link
                                v-if="sub.can_report"
                                :href="
                                    route('account.problems.create', sub.number)
                                "
                                class="text-link inline-flex min-h-11 items-center gap-2"
                            >
                                <MessageSquareWarning
                                    class="h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                Report a problem
                                <span class="font-normal text-board-muted"
                                    >· until {{ sub.report_until }}</span
                                >
                            </Link>
                            <Link
                                v-if="sub.can_report || sub.problem"
                                :href="route('legal.refunds')"
                                class="inline-flex min-h-11 items-center text-sm text-board-muted underline underline-offset-4 hover:text-ink"
                                >How returns and refunds work</Link
                            >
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
                                    <p
                                        v-if="item.review"
                                        class="mt-1 flex items-center gap-2 text-sm"
                                    >
                                        You rated it
                                        <StarRating
                                            :value="item.review.rating"
                                        />
                                    </p>
                                    <Link
                                        v-else-if="item.can_review"
                                        :href="
                                            route(
                                                'account.reviews.create',
                                                item.id,
                                            )
                                        "
                                        class="text-link mt-1 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold"
                                        :aria-label="`Rate ${item.name}`"
                                    >
                                        <Star
                                            class="h-4 w-4"
                                            aria-hidden="true"
                                        />
                                        Rate it
                                    </Link>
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
                                    {{ parcelPayLabel(sub) }}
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
                                    <span class="mt-1 block text-board-muted">{{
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
                            <template v-if="online"
                                >{{ order.payment
                                }}<template
                                    v-if="
                                        order.refunded_cents > 0 &&
                                        order.payment_status === 'paid'
                                    "
                                    >. Refunded so far:
                                    <Price :cents="order.refunded_cents" />.
                                </template></template
                            >
                            <template v-else
                                >Cash on Delivery: paid to each courier, parcel
                                by parcel.</template
                            >
                        </p>
                    </section>
                </aside>
            </div>
        </div>
    </StorefrontLayout>
</template>
