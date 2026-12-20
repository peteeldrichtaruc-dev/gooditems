<script setup lang="ts">
import { announce } from '@/announcer';
import BusyLabel from '@/Components/BusyLabel.vue';
import Button from '@/Components/Button.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import EmptyState from '@/Components/EmptyState.vue';
import Notice from '@/Components/Notice.vue';
import PageMeta from '@/Components/PageMeta.vue';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import QuantityInput from '@/Components/QuantityInput.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { BasketLine, BasketPageProps } from '@/types/storefront';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    CircleAlert,
    CreditCard,
    ShoppingBasket,
    Trash2,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';

/*
 * The basket: lines grouped by stall, each with its subtotal and flat
 * shipping fee, then one total. Everything is priced on the server from the
 * products as they are now; this page only sends quantities. Lines that
 * can't be bought now stay, marked, out of the totals, with Remove only.
 * Check out leads to /checkout (Cash on Delivery).
 */
const props = defineProps<BasketPageProps>();
const page = usePage();

const tones = ['kraft', 'tarp', 'sun', 'price'] as const;

// Quantities as shown in the steppers; sent after a short pause so quick
// taps on + and − become one request.
const quantities = reactive<Record<string, number>>({});
watch(
    () => props.groups,
    (groups) => {
        for (const group of groups)
            for (const item of group.items)
                quantities[item.slug] = item.quantity;
    },
    { immediate: true },
);

const busySlug = ref<string | null>(null);
const heading = ref<HTMLElement | null>(null);
// The line the last request was about, so its error shows on that line.
const lastSlug = ref<string | null>(null);
const lineError = computed(() =>
    lastSlug.value ? (page.props.errors.quantity ?? null) : null,
);

const timers = new Map<string, ReturnType<typeof setTimeout>>();
onBeforeUnmount(() => timers.forEach((timer) => clearTimeout(timer)));

function changed(item: BasketLine) {
    clearTimeout(timers.get(item.slug));
    timers.set(
        item.slug,
        setTimeout(() => {
            if (quantities[item.slug] === item.quantity) return;
            send('patch', item, { quantity: quantities[item.slug] });
        }, 500),
    );
}

function remove(item: BasketLine) {
    clearTimeout(timers.get(item.slug));
    send('delete', item, {}, `Removed ${item.name} from your basket.`);
}

function send(
    method: 'patch' | 'delete',
    item: BasketLine,
    data: Record<string, number>,
    done?: string,
) {
    if (busySlug.value) return;
    lastSlug.value = item.slug;
    const url =
        method === 'patch'
            ? route('basket.items.update', item.slug)
            : route('basket.items.destroy', item.slug);
    router.visit(url, {
        method,
        data,
        preserveScroll: true,
        // Same page instance, so focus can move to the heading after a removal.
        preserveState: true,
        onStart: () => (busySlug.value = item.slug),
        onFinish: () => (busySlug.value = null),
        onSuccess: () => {
            if (!done) return;
            announce(done);
            heading.value?.focus();
        },
        onError: () => {
            // Put the stepper back to what the basket really holds.
            quantities[item.slug] = item.quantity;
        },
    });
}

const stallCount = computed(
    () => props.groups.filter((group) => group.subtotal_cents > 0).length,
);
const summaryLine = computed(() => {
    const items = `${props.totals.count} ${props.totals.count === 1 ? 'item' : 'items'}`;
    const stalls = `${stallCount.value} ${stallCount.value === 1 ? 'stall' : 'stalls'}`;
    return `${items} from ${stalls}`;
});
</script>

<template>
    <PageMeta title="Your basket" :meta="meta" />

    <StorefrontLayout>
        <div class="mx-auto max-w-market px-4 py-8 md:px-6 md:py-12">
            <h1
                ref="heading"
                tabindex="-1"
                class="sign text-5xl focus:outline-none md:text-6xl"
            >
                Your basket
            </h1>
            <p v-if="groups.length && totals.count" class="mt-2 text-kraft-ink">
                {{ summaryLine }} ·
                <Price :cents="totals.total_cents" class="font-semibold" />
                total with shipping
            </p>

            <EmptyState
                v-if="!groups.length"
                class="mt-8"
                :icon="ShoppingBasket"
                title="Your basket is empty"
                body="Add things from any stall and they wait here. You pay once for everything, cash on delivery included."
                :action-href="route('products.index')"
                action-label="Browse the stalls"
            />

            <div
                v-else
                class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-8"
            >
                <div class="min-w-0 space-y-5 lg:col-span-2">
                    <Notice v-for="notice in notices" :key="notice" tone="info">
                        {{ notice }}
                    </Notice>
                    <Notice v-if="problems" tone="info">
                        {{
                            problems === 1
                                ? 'One item can’t be bought right now. It’s marked below and left out of your total.'
                                : `${problems} items can’t be bought right now. They’re marked below and left out of your total.`
                        }}
                    </Notice>

                    <!-- One stall board per store. -->
                    <section
                        v-for="group in groups"
                        :key="group.store.slug"
                        class="board"
                        :aria-labelledby="`stall-${group.store.slug}`"
                    >
                        <h2
                            :id="`stall-${group.store.slug}`"
                            class="flex items-baseline gap-2 bg-ink px-4 py-2 text-board"
                        >
                            <span class="sign shrink-0 text-lg text-sun"
                                >Stall {{ group.store.stall }}</span
                            >
                            <Link
                                :href="route('stores.show', group.store.slug)"
                                class="truncate font-semibold hover:underline"
                                >{{ group.store.name }}</Link
                            >
                            <span
                                class="ml-auto hidden shrink-0 text-sm text-board/80 sm:inline"
                                >Ships from {{ group.store.town }}</span
                            >
                        </h2>

                        <ul>
                            <li
                                v-for="(item, i) in group.items"
                                :key="item.slug"
                                class="flex flex-wrap gap-x-4 gap-y-3 border-b border-dashed border-board-line p-4"
                                :aria-busy="busySlug === item.slug || undefined"
                            >
                                <Link
                                    :href="route('products.show', item.slug)"
                                    class="block w-16 shrink-0 self-start border-2 border-ink sm:w-20"
                                    :class="{ 'opacity-60': item.problem }"
                                    tabindex="-1"
                                    aria-hidden="true"
                                >
                                    <ProductImage
                                        :src="item.image_url"
                                        :alt="item.name"
                                        :icon="categoryIcon(item.category_icon)"
                                        :tone="tones[i % tones.length]"
                                    />
                                </Link>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <Link
                                        :href="
                                            route('products.show', item.slug)
                                        "
                                        class="font-semibold leading-snug hover:underline"
                                        >{{ item.name }}</Link
                                    >
                                    <p class="text-sm text-board-muted">
                                        <Price :cents="item.price_cents" />
                                        each
                                    </p>
                                    <p
                                        v-if="item.problem"
                                        class="inline-block bg-ink px-2 py-0.5 text-sm font-semibold text-board"
                                    >
                                        {{ item.problem }}
                                    </p>
                                </div>

                                <div
                                    class="flex shrink-0 basis-full flex-wrap items-center gap-3 sm:basis-auto sm:flex-nowrap sm:gap-4"
                                >
                                    <QuantityInput
                                        v-if="!item.problem"
                                        v-model="quantities[item.slug]"
                                        :max="item.stock"
                                        :label="`Quantity of ${item.name}`"
                                        hide-label
                                        :disabled="busySlug !== null"
                                        @update:model-value="changed(item)"
                                    />
                                    <span
                                        v-if="!item.problem"
                                        class="tnum ml-auto text-right font-semibold sm:order-last sm:min-w-24"
                                    >
                                        <span class="sr-only">Line total </span>
                                        <Price :cents="item.line_cents" />
                                    </span>
                                    <button
                                        type="button"
                                        class="inline-flex h-11 min-w-11 items-center justify-center gap-2 px-1 font-semibold text-board-muted hover:text-ink disabled:opacity-50"
                                        :disabled="busySlug !== null"
                                        @click="remove(item)"
                                    >
                                        <BusyLabel
                                            :busy="busySlug === item.slug"
                                            status="Updating your basket…"
                                            loading-label="Removing…"
                                        >
                                            <span
                                                class="inline-flex items-center gap-2"
                                            >
                                                <Trash2
                                                    class="h-5 w-5"
                                                    aria-hidden="true"
                                                />
                                                <span
                                                    :class="
                                                        item.problem
                                                            ? ''
                                                            : 'sr-only sm:not-sr-only'
                                                    "
                                                    >Remove</span
                                                ><span class="sr-only">
                                                    {{ item.name }}</span
                                                >
                                            </span>
                                        </BusyLabel>
                                    </button>
                                </div>

                                <p
                                    v-if="lineError && lastSlug === item.slug"
                                    role="alert"
                                    class="basis-full font-semibold text-price sm:pl-24"
                                >
                                    {{ lineError }}
                                </p>
                            </li>
                        </ul>

                        <dl
                            v-if="group.subtotal_cents > 0"
                            class="space-y-1 px-4 py-4"
                        >
                            <!-- One item: the line total already shows its price, so skip the repeat. -->
                            <div
                                v-if="group.items.length > 1"
                                class="flex justify-between gap-4"
                            >
                                <dt>Items</dt>
                                <dd><Price :cents="group.subtotal_cents" /></dd>
                            </div>
                            <div
                                class="flex justify-between gap-4 text-board-muted"
                            >
                                <dt>
                                    Shipping from {{ group.store.name }}, one
                                    fee for the lot
                                </dt>
                                <dd>
                                    <span v-if="group.shipping_cents === 0"
                                        >Free</span
                                    >
                                    <Price
                                        v-else
                                        :cents="group.shipping_cents"
                                    />
                                </dd>
                            </div>
                            <div
                                class="flex justify-between gap-4 border-t border-dashed border-board-line pt-2 font-semibold"
                            >
                                <dt>Stall subtotal (incl. shipping)</dt>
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
                        <p
                            v-if="group.subtotal_cents > 0 && !group.cod"
                            class="flex items-start gap-2 border-t border-dashed border-board-line px-4 py-3 text-sm leading-relaxed"
                        >
                            <CreditCard
                                class="mt-0.5 h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >Online payment only: this stall’s items can’t
                                be paid by Cash on Delivery. Pay for them online
                                at checkout.</span
                            >
                        </p>
                    </section>
                </div>

                <!-- The total, paid once. -->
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
                    <div class="space-y-3 border-t-2 border-ink px-4 py-4">
                        <Button
                            v-if="problems === 0"
                            :href="route('checkout.show')"
                            class="w-full"
                            >Check out</Button
                        >
                        <p v-else class="flex items-start gap-2">
                            <CircleAlert
                                class="mt-0.5 h-5 w-5 shrink-0 text-price"
                                aria-hidden="true"
                            />
                            <span>
                                Remove the
                                {{ problems === 1 ? 'item' : 'items' }} that
                                can’t be bought to check out.
                            </span>
                        </p>
                        <p class="text-sm leading-relaxed text-board-muted">
                            One checkout for every stall. With Cash on Delivery,
                            you pay each stall’s parcel when it arrives. All
                            shipping fees are already included—no surprises at
                            checkout.
                        </p>
                        <Link
                            :href="route('products.index')"
                            class="text-link inline-block font-semibold"
                            >Keep shopping</Link
                        >
                    </div>
                </aside>
            </div>
        </div>
    </StorefrontLayout>
</template>
