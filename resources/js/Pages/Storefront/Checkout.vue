<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import LoadingOverlay from '@/Components/LoadingOverlay.vue';
import Notice from '@/Components/Notice.vue';
import PageMeta from '@/Components/PageMeta.vue';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import Turnstile from '@/Components/Turnstile.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { CheckoutPageProps } from '@/types/storefront';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Banknote,
    CircleAlert,
    CreditCard,
    MapPin,
    Pencil,
    Plus,
    Truck,
} from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/*
 * Checkout, one page: where to deliver, the order by stall, how to pay (Cash
 * on Delivery, or online through PayMongo with the methods in PAYMONGO_METHODS), then
 * Place order. Paying online sends the shopper to PayMongo's page; the order
 * counts as paid only when PayMongo confirms it to the server. Everything shown is priced on the server;
 * placing sends only the address, the fingerprint of what was reviewed and
 * the human check. If anything changed (price, shipping, stock), the server
 * stops, this page reloads with the new review and says what changed.
 */
const props = defineProps<CheckoutPageProps>();
const page = usePage();

const tones = ['kraft', 'tarp', 'sun', 'price'] as const;

const defaultAddress = props.addresses.find((a) => a.is_default);
const form = useForm({
    address_id: (defaultAddress ?? props.addresses[0])?.id ?? null,
    fingerprint: props.fingerprint,
    // A stall that can't take Cash on Delivery right now means paying online.
    payment_method: (props.cod_blocked.length && props.onlinePayments
        ? 'online'
        : 'cod') as 'cod' | 'online',
    turnstile_token: '',
});

const turnstile = ref<InstanceType<typeof Turnstile> | null>(null);
const checking = ref(false);
const changeNotice = ref<HTMLElement | null>(null);

const stallCount = computed(() => props.groups.length);
const blocked = computed(() => props.problems > 0);
const online = computed(() => form.payment_method === 'online');
const codOff = computed(() => props.cod_blocked.length > 0);
// Neither way works: a stall can't take Cash on Delivery and online payment is off.
const cantPay = computed(() => codOff.value && !props.onlinePayments);
const codOffNames = computed(() => {
    const names = props.cod_blocked;
    return names.length > 1
        ? `${names.slice(0, -1).join(', ')} and ${names[names.length - 1]}`
        : names[0];
});
// "basket" errors: the order changed between review and placing.
const changed = computed(
    () => (page.props.errors as Record<string, string>).basket,
);

async function placeOrder() {
    if (checking.value || form.processing || blocked.value || cantPay.value)
        return;
    checking.value = true;
    await turnstile.value?.whenReady();
    checking.value = false;

    // The review on screen is what's being agreed to.
    form.fingerprint = props.fingerprint;
    form.post(route('checkout.store'), {
        preserveScroll: false,
        onError: () => {
            turnstile.value?.reset();
            nextTick(() => changeNotice.value?.focus());
        },
    });
}
</script>

<template>
    <PageMeta title="Checkout" :meta="meta" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-market px-4 py-8 md:px-6 md:py-12">
            <Link :href="route('basket')" class="text-link text-kraft-ink"
                >Back to your basket</Link
            >
            <h1 class="sign mt-3 text-5xl md:text-6xl">Checkout</h1>
            <p class="mt-2 text-lg">
                {{ totals.count }}
                {{ totals.count === 1 ? 'item' : 'items' }} from
                {{ stallCount }} {{ stallCount === 1 ? 'stall' : 'stalls' }}.
            </p>

            <!-- What changed since the last look, or what blocks the order. -->
            <div
                ref="changeNotice"
                tabindex="-1"
                class="mt-6 space-y-3 empty:hidden focus:outline-none"
            >
                <div
                    v-if="changed"
                    role="alert"
                    class="flex items-start gap-3 border-l-4 border-price bg-board px-4 py-3"
                >
                    <CircleAlert
                        class="mt-0.5 h-5 w-5 shrink-0 text-price"
                        aria-hidden="true"
                    />
                    <p class="leading-snug">
                        <span class="font-semibold"
                            >Your order wasn’t placed.</span
                        >
                        {{ changed }}
                    </p>
                </div>
                <div
                    v-if="blocked"
                    class="flex items-start gap-3 border-l-4 border-price bg-board px-4 py-3"
                >
                    <CircleAlert
                        class="mt-0.5 h-5 w-5 shrink-0 text-price"
                        aria-hidden="true"
                    />
                    <p class="leading-snug">
                        {{ problems }}
                        {{ problems === 1 ? 'item' : 'items' }} in your basket
                        can’t be bought now.
                        <Link
                            :href="route('basket')"
                            class="text-link font-semibold"
                            >Remove {{ problems === 1 ? 'it' : 'them' }} in your
                            basket</Link
                        >
                        to place your order.
                    </p>
                </div>
                <Notice v-for="notice in notices" :key="notice" tone="info">{{
                    notice
                }}</Notice>
            </div>

            <form
                class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-8"
                novalidate
                @submit.prevent="placeOrder"
            >
                <div class="min-w-0 space-y-6 lg:col-span-2">
                    <!-- 1. Deliver to -->
                    <section class="board" aria-labelledby="deliver-title">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink px-4 py-3"
                        >
                            <h2 id="deliver-title" class="sign text-2xl">
                                <span class="text-board-muted">1.</span>
                                Deliver to
                            </h2>
                            <Link
                                v-if="addresses.length"
                                :href="
                                    route('account.addresses.create', {
                                        return: 'checkout',
                                    })
                                "
                                class="inline-flex min-h-11 items-center gap-2 font-semibold hover:underline"
                            >
                                <Plus class="h-4 w-4" aria-hidden="true" />
                                New address
                            </Link>
                        </div>

                        <div v-if="!addresses.length" class="px-4 py-5">
                            <p class="flex items-start gap-3">
                                <MapPin
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <span
                                    >Add where your parcels should go. It’s
                                    saved for next time.</span
                                >
                            </p>
                            <Button
                                class="mt-4"
                                :href="
                                    route('account.addresses.create', {
                                        return: 'checkout',
                                    })
                                "
                            >
                                Add a delivery address
                            </Button>
                            <p
                                v-if="form.errors.address_id"
                                class="mt-3 flex items-start gap-1.5 text-sm font-semibold text-price"
                            >
                                <CircleAlert
                                    class="mt-0.5 h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{ form.errors.address_id }}
                            </p>
                        </div>

                        <fieldset v-else class="px-4 py-4">
                            <legend class="sr-only">Delivery address</legend>
                            <div class="grid gap-3 md:grid-cols-2">
                                <label
                                    v-for="address in addresses"
                                    :key="address.id"
                                    class="flex cursor-pointer gap-3 border-2 px-3 py-3"
                                    :class="
                                        form.address_id === address.id
                                            ? 'border-ink ring-2 ring-inset ring-ink'
                                            : 'border-board-line hover:border-ink'
                                    "
                                >
                                    <input
                                        v-model="form.address_id"
                                        type="radio"
                                        name="address_id"
                                        :value="address.id"
                                        class="radio"
                                    />
                                    <span class="min-w-0 flex-1 space-y-1">
                                        <span
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <span class="font-semibold">{{
                                                address.label ||
                                                address.recipient_name
                                            }}</span>
                                            <Badge
                                                v-if="address.is_default"
                                                tone="sun"
                                                >Default</Badge
                                            >
                                        </span>
                                        <span
                                            class="block text-sm leading-relaxed"
                                        >
                                            <template v-if="address.label"
                                                >{{ address.recipient_name }}
                                                ·
                                            </template>
                                            <span class="tnum">{{
                                                address.phone
                                            }}</span>
                                        </span>
                                        <span
                                            class="block text-sm leading-relaxed text-board-muted"
                                            >{{
                                                address.lines.join(', ')
                                            }}</span
                                        >
                                    </span>
                                </label>
                            </div>
                            <p
                                v-if="form.errors.address_id"
                                class="mt-3 flex items-start gap-1.5 text-sm font-semibold text-price"
                            >
                                <CircleAlert
                                    class="mt-0.5 h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{ form.errors.address_id }}
                            </p>
                            <Link
                                :href="route('account.addresses.index')"
                                class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold hover:underline"
                            >
                                <Pencil class="h-4 w-4" aria-hidden="true" />
                                Edit addresses
                            </Link>
                        </fieldset>
                    </section>

                    <!-- 2. The order, by stall -->
                    <section aria-labelledby="order-title" class="space-y-4">
                        <h2 id="order-title" class="sign text-2xl">
                            <span class="text-kraft-ink">2.</span>
                            Your order, by stall
                        </h2>
                        <section
                            v-for="group in groups"
                            :key="group.store.slug"
                            class="board"
                            :aria-labelledby="`stall-${group.store.slug}`"
                        >
                            <div
                                class="flex flex-wrap items-baseline justify-between gap-x-3 border-b-2 border-ink px-4 py-3"
                            >
                                <h3
                                    :id="`stall-${group.store.slug}`"
                                    class="sign text-xl"
                                >
                                    {{ group.store.name }}
                                </h3>
                                <p class="text-sm text-board-muted">
                                    Stall {{ group.store.stall
                                    }}<template v-if="group.store.town">
                                        · ships from
                                        {{ group.store.town }}</template
                                    >
                                </p>
                            </div>
                            <ul
                                class="divide-y divide-dashed divide-board-line"
                            >
                                <li
                                    v-for="(item, i) in group.items"
                                    :key="item.slug"
                                    class="flex items-center gap-3 px-4 py-3"
                                >
                                    <div
                                        class="w-12 shrink-0 border-2 border-ink"
                                        :class="{ 'opacity-60': item.problem }"
                                    >
                                        <ProductImage
                                            :src="item.image_url"
                                            :alt="item.name"
                                            :icon="
                                                categoryIcon(item.category_icon)
                                            "
                                            :tone="tones[i % tones.length]"
                                        />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold leading-snug">
                                            {{ item.name }}
                                        </p>
                                        <p
                                            v-if="item.problem"
                                            class="text-sm font-semibold text-price"
                                        >
                                            {{ item.problem }}, not included
                                        </p>
                                        <p
                                            v-else
                                            class="text-sm text-board-muted"
                                        >
                                            {{ item.quantity }} ×
                                            <Price :cents="item.price_cents" />
                                        </p>
                                    </div>
                                    <Price
                                        v-if="!item.problem"
                                        :cents="item.line_cents"
                                        class="font-semibold"
                                    />
                                </li>
                            </ul>
                            <dl
                                v-if="group.subtotal_cents > 0"
                                class="space-y-1 border-t-2 border-ink px-4 py-3"
                            >
                                <div class="flex justify-between gap-4">
                                    <dt>Shipping</dt>
                                    <dd>
                                        <span
                                            v-if="group.shipping_cents === 0"
                                            class="font-semibold"
                                            >Free</span
                                        >
                                        <Price
                                            v-else
                                            :cents="group.shipping_cents"
                                        />
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-4 font-semibold"
                                >
                                    <dt class="flex items-center gap-2">
                                        <Truck
                                            class="h-4 w-4"
                                            aria-hidden="true"
                                        />
                                        {{
                                            online
                                                ? 'Parcel total'
                                                : 'Pay when this parcel arrives'
                                        }}
                                    </dt>
                                    <dd>
                                        <Price
                                            :cents="
                                                group.subtotal_cents +
                                                group.shipping_cents
                                            "
                                        />
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    </section>

                    <!-- 3. Payment -->
                    <section class="board" aria-labelledby="pay-title">
                        <h2
                            id="pay-title"
                            class="sign border-b-2 border-ink px-4 py-3 text-2xl"
                        >
                            <span class="text-board-muted">3.</span>
                            Payment
                        </h2>
                        <fieldset class="space-y-3 px-4 py-4">
                            <legend class="sr-only">How you’ll pay</legend>
                            <label
                                class="flex gap-3 border-2 px-3 py-3"
                                :class="[
                                    !online
                                        ? 'border-ink ring-2 ring-inset ring-ink'
                                        : 'border-board-line',
                                    codOff
                                        ? 'cursor-not-allowed text-board-muted'
                                        : 'cursor-pointer hover:border-ink',
                                ]"
                            >
                                <input
                                    v-model="form.payment_method"
                                    type="radio"
                                    name="payment_method"
                                    value="cod"
                                    class="radio"
                                    :disabled="codOff"
                                    aria-describedby="cod-hint"
                                />
                                <Banknote
                                    class="mt-0.5 h-6 w-6 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 flex-1 space-y-1">
                                    <span class="block font-semibold"
                                        >Cash on Delivery</span
                                    >
                                    <span
                                        id="cod-hint"
                                        class="block leading-relaxed"
                                    >
                                        <template v-if="codOff"
                                            >Not available for
                                            {{ codOffNames }}’s items right now.
                                            {{
                                                onlinePayments
                                                    ? 'Pay online, or'
                                                    : 'Online payment is off too, so'
                                            }}
                                            <Link
                                                :href="route('basket')"
                                                class="font-semibold text-ink underline underline-offset-4"
                                                >remove them from your
                                                basket</Link
                                            >
                                            to pay the rest by Cash on
                                            Delivery.</template
                                        >
                                        <template v-else-if="stallCount > 1"
                                            >Each stall ships its own parcel, so
                                            you’ll pay {{ stallCount }} couriers
                                            in cash, one per parcel, as shown
                                            above. Have the exact amount ready
                                            if you can.</template
                                        >
                                        <template v-else
                                            >Pay the courier in cash when your
                                            parcel arrives. Have the exact
                                            amount ready if you can.</template
                                        >
                                    </span>
                                </span>
                            </label>
                            <label
                                class="flex gap-3 border-2 px-3 py-3"
                                :class="[
                                    online
                                        ? 'border-ink ring-2 ring-inset ring-ink'
                                        : 'border-board-line',
                                    onlinePayments
                                        ? 'cursor-pointer hover:border-ink'
                                        : 'cursor-not-allowed text-board-muted',
                                ]"
                            >
                                <input
                                    v-model="form.payment_method"
                                    type="radio"
                                    name="payment_method"
                                    value="online"
                                    class="radio"
                                    :disabled="!onlinePayments"
                                    aria-describedby="online-hint"
                                />
                                <CreditCard
                                    class="mt-0.5 h-6 w-6 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 flex-1 space-y-1">
                                    <span class="block font-semibold"
                                        >Pay now:
                                        {{
                                            $page.props.onlinePayment.summary
                                        }}</span
                                    >
                                    <span
                                        id="online-hint"
                                        class="block leading-relaxed"
                                    >
                                        <template v-if="onlinePayments"
                                            >Pay the whole order once on
                                            PayMongo’s secure page. Nothing to
                                            pay when the parcels
                                            arrive.</template
                                        >
                                        <template v-else
                                            >Not available right now. Choose
                                            Cash on Delivery.</template
                                        >
                                    </span>
                                </span>
                            </label>
                            <p class="text-sm leading-relaxed text-board-muted">
                                Refunds work per parcel. If something is wrong
                                with one stall’s order, that stall handles it
                                and refunds only that parcel. Cash on Delivery
                                refunds go to your GCash or bank account; online
                                payments are refunded through PayMongo. See
                                <Link
                                    :href="route('legal.refunds')"
                                    class="text-link font-semibold"
                                    >Returns &amp; refunds</Link
                                >.
                            </p>
                            <p
                                v-if="form.errors.payment_method"
                                class="flex items-start gap-1.5 text-sm font-semibold text-price"
                            >
                                <CircleAlert
                                    class="mt-0.5 h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{ form.errors.payment_method }}
                            </p>
                        </fieldset>
                    </section>
                </div>

                <!-- Total and Place order -->
                <aside
                    class="board lg:sticky lg:top-6"
                    aria-labelledby="total-title"
                >
                    <h2
                        id="total-title"
                        class="sign border-b-2 border-ink px-4 py-3 text-2xl"
                    >
                        Total
                    </h2>
                    <dl class="space-y-1 px-4 py-4">
                        <div class="flex justify-between gap-4">
                            <dt>Items</dt>
                            <dd><Price :cents="totals.items_cents" /></dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>
                                Shipping ({{ stallCount }}
                                {{ stallCount === 1 ? 'stall' : 'stalls' }})
                            </dt>
                            <dd><Price :cents="totals.shipping_cents" /></dd>
                        </div>
                        <div
                            class="flex items-baseline justify-between gap-4 border-t border-dashed border-board-line pt-3"
                        >
                            <dt class="sign text-2xl">Total</dt>
                            <dd>
                                <Price
                                    :cents="totals.total_cents"
                                    class="font-sign text-3xl font-extrabold text-price"
                                />
                            </dd>
                        </div>
                    </dl>
                    <div class="space-y-4 border-t-2 border-ink px-4 py-4">
                        <Turnstile
                            ref="turnstile"
                            v-model="form.turnstile_token"
                            :error="form.errors.turnstile_token"
                            action="checkout"
                        />
                        <p class="text-sm leading-relaxed text-board-muted">
                            By placing this order, you agree to the
                            <Link :href="route('legal.terms')" class="text-link"
                                >Terms of Use</Link
                            >. Each stall sells and ships its own items.
                            Something wrong when it arrives? See
                            <Link
                                :href="route('legal.refunds')"
                                class="text-link"
                                >Returns &amp; refunds</Link
                            >.
                        </p>
                        <Button
                            type="submit"
                            class="w-full"
                            :loading="form.processing || checking"
                            :loading-label="
                                online
                                    ? 'Opening payment…'
                                    : 'Placing your order…'
                            "
                            :disabled="blocked || cantPay || !form.address_id"
                        >
                            {{ online ? 'Place order and pay' : 'Place order' }}
                        </Button>
                        <p
                            v-if="online"
                            class="text-sm leading-relaxed text-board-muted"
                        >
                            Next, you’ll pay
                            <Price :cents="totals.total_cents" /> on PayMongo’s
                            page. We hold your items for
                            {{ paymentWindow }} minutes while you pay, then send
                            the order to
                            {{ stallCount > 1 ? 'the stalls' : 'the stall' }}.
                        </p>
                        <p
                            v-else
                            class="text-sm leading-relaxed text-board-muted"
                        >
                            You pay in cash when
                            {{
                                stallCount > 1
                                    ? 'each parcel arrives'
                                    : 'your parcel arrives'
                            }}. We’ll email your order to
                            {{ page.props.auth.user?.email }}.
                        </p>
                    </div>
                </aside>
            </form>
        </div>

        <LoadingOverlay
            :show="form.processing"
            :message="online ? 'Taking you to payment…' : 'Placing your order…'"
        />
    </StorefrontLayout>
</template>
