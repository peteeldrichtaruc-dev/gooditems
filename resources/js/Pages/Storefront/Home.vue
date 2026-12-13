<script setup lang="ts">
import Price from '@/Components/Price.vue';
import ProductBoard from '@/Components/ProductBoard.vue';
import SearchForm from '@/Components/SearchForm.vue';
import StoreStall from '@/Components/StoreStall.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { categories, products, sampleBasket, stores } from '@/samples/home';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeCheck,
    Banknote,
    Info,
    ShoppingBasket,
} from 'lucide-vue-next';

const basketGroups = sampleBasket.groups.map((group) => {
    const itemsCents = group.items.reduce(
        (sum, item) => sum + item.priceCents * item.qty,
        0,
    );
    return {
        ...group,
        itemsCents,
        subtotalCents: itemsCents + group.shippingCents,
    };
});
const basketTotalCents = basketGroups.reduce(
    (sum, group) => sum + group.subtotalCents,
    0,
);
</script>

<template>
    <Head>
        <title>Independent Filipino stores, one basket</title>
        <meta
            name="description"
            content="Gooditems is a market of independent Filipino stores, each checked before it opens. Fill one basket from many stores and pay once, including cash on delivery."
        />
    </Head>

    <StorefrontLayout :header-search="false" :aisle-nav="false" flush-footer>
        <!-- Hero: the market sign, the promise, the search. -->
        <section
            aria-labelledby="hero-title"
            class="mx-auto max-w-market px-4 pb-6 pt-6 md:px-6 md:pb-10 md:pt-12"
        >
            <h1 id="hero-title" class="sign max-w-4xl text-5xl md:text-7xl">
                The weekend market, open every day.
            </h1>
            <p
                class="mt-3 max-w-2xl text-base leading-relaxed text-kraft-ink md:mt-4 md:text-xl"
            >
                Independent Filipino stores, each one checked by our team before
                it opens. Fill one basket from many stalls and pay once, cash on
                delivery included.
            </p>
            <div class="mt-5 max-w-3xl md:mt-6">
                <SearchForm size="lg" />
            </div>
            <ul
                class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold md:mt-6 md:gap-x-8 md:text-base"
            >
                <li class="flex items-center gap-2">
                    <BadgeCheck class="h-5 w-5 shrink-0" aria-hidden="true" />
                    Every stall checked before it opens
                </li>
                <li class="flex items-center gap-2">
                    <ShoppingBasket
                        class="h-5 w-5 shrink-0"
                        aria-hidden="true"
                    />
                    One basket, many stalls
                </li>
                <li class="flex items-center gap-2">
                    <Banknote class="h-5 w-5 shrink-0" aria-hidden="true" />
                    Cash on delivery
                </li>
            </ul>
        </section>

        <!-- Aisles: one row of aisle signs (replaces the layout's aisle strip on home). -->
        <nav
            aria-labelledby="aisles-title"
            class="mx-auto max-w-market md:px-6"
        >
            <h2 id="aisles-title" class="sr-only">Aisles</h2>
            <ul
                class="scroll-cue flex gap-2 overflow-x-auto px-4 pb-1 md:flex-wrap md:px-0"
            >
                <li
                    v-for="category in categories"
                    :key="category.slug"
                    class="shrink-0"
                >
                    <Link
                        :href="route('categories.show', category.slug)"
                        class="board sign flex h-11 items-center gap-2 whitespace-nowrap px-3 text-lg transition-colors hover:bg-sun"
                    >
                        <component
                            :is="category.icon"
                            class="h-5 w-5"
                            :stroke-width="1.75"
                            aria-hidden="true"
                        />
                        {{ category.name }}
                    </Link>
                </li>
            </ul>
        </nav>

        <!-- Honest preview notice: everything below is sample content. -->
        <div class="mx-auto mt-6 max-w-market px-4 md:mt-8 md:px-6">
            <p
                class="flex items-start gap-2 bg-ink px-3 py-2 text-sm text-board md:text-base"
            >
                <Info
                    class="mt-0.5 h-4 w-4 shrink-0 text-sun"
                    aria-hidden="true"
                />
                <span>
                    <strong class="font-semibold text-sun">Preview.</strong>
                    We’re getting ready to open. Stores and products below are
                    samples.
                </span>
            </p>
        </div>

        <!-- New arrivals: product boards. -->
        <section
            aria-labelledby="fresh-title"
            class="mx-auto max-w-market px-4 pt-6 md:px-6 md:pt-12"
        >
            <div
                class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between sm:gap-4"
            >
                <h2 id="fresh-title" class="sign text-4xl md:text-5xl">
                    Fresh on the boards
                </h2>
                <p class="text-sm font-semibold text-kraft-ink sm:pb-1">
                    Sample products
                </p>
            </div>
            <ul class="mt-6 grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
                <li
                    v-for="product in products"
                    :key="product.slug"
                    class="flex"
                >
                    <ProductBoard
                        class="w-full"
                        :href="route('products.show', product.slug)"
                        :name="product.name"
                        :price-cents="product.priceCents"
                        :stock="product.stock"
                        :store-name="product.store.name"
                        :stall="product.store.stall"
                        :icon="product.icon"
                        :tone="product.tone"
                        sample
                    />
                </li>
            </ul>
        </section>

        <!-- One basket, many stalls: a worked sample basket. -->
        <section
            aria-labelledby="basket-title"
            class="mx-auto grid max-w-market gap-8 px-4 pt-12 md:px-6 md:pt-16 lg:grid-cols-5 lg:items-start"
        >
            <div class="lg:col-span-2">
                <h2 id="basket-title" class="sign text-4xl md:text-5xl">
                    One basket, many stalls
                </h2>
                <p
                    class="mt-4 max-w-prose text-lg leading-relaxed text-kraft-ink"
                >
                    Pick up coffee from one stall and a mug from another, then
                    pay once. Each stall packs and ships its own items, so you
                    see each stall’s shipping fee before you pay. Nothing is
                    added at checkout.
                </p>
            </div>
            <figure class="board lg:col-span-3">
                <figcaption
                    class="flex items-center justify-between border-b-board border-ink px-4 py-3"
                >
                    <span class="sign text-2xl">Your basket</span>
                    <span class="text-sm font-semibold text-board-muted"
                        >Sample</span
                    >
                </figcaption>
                <div
                    v-for="group in basketGroups"
                    :key="group.store.slug"
                    class="border-b border-dashed border-board-line px-4 py-4"
                >
                    <p
                        class="font-sign text-sm font-semibold uppercase tracking-label text-board-muted"
                    >
                        Stall {{ group.store.stall }} · {{ group.store.name }}
                    </p>
                    <dl class="mt-2 space-y-1">
                        <div
                            v-for="item in group.items"
                            :key="item.name"
                            class="flex justify-between gap-4"
                        >
                            <dt>{{ item.name }} × {{ item.qty }}</dt>
                            <dd>
                                <Price :cents="item.priceCents * item.qty" />
                            </dd>
                        </div>
                        <div
                            class="flex justify-between gap-4 text-board-muted"
                        >
                            <dt>Shipping from this stall</dt>
                            <dd><Price :cents="group.shippingCents" /></dd>
                        </div>
                    </dl>
                </div>
                <div
                    class="flex items-baseline justify-between gap-4 px-4 py-4"
                >
                    <span class="sign text-2xl">Total, paid once</span>
                    <Price
                        :cents="basketTotalCents"
                        class="font-sign text-3xl font-extrabold text-price"
                    />
                </div>
            </figure>
        </section>

        <!-- Featured stores. -->
        <section
            aria-labelledby="stalls-title"
            class="mx-auto max-w-market px-4 pt-12 md:px-6 md:pt-16"
        >
            <div
                class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between sm:gap-4"
            >
                <h2 id="stalls-title" class="sign text-4xl md:text-5xl">
                    Meet the stallholders
                </h2>
                <p class="text-sm font-semibold text-kraft-ink sm:pb-1">
                    Sample stores
                </p>
            </div>
            <ul class="mt-6 grid gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-4">
                <li v-for="store in stores" :key="store.slug" class="flex">
                    <StoreStall
                        class="w-full"
                        :href="route('stores.show', store.slug)"
                        :name="store.name"
                        :stall="store.stall"
                        :town="store.town"
                        :sells="store.sells"
                    />
                </li>
            </ul>
        </section>

        <!-- Seller invitation. -->
        <div class="scallop-up mt-16" aria-hidden="true" />
        <section
            aria-labelledby="sell-title"
            class="on-tarp bg-tarp text-board"
        >
            <div
                class="mx-auto grid max-w-market gap-6 px-4 py-12 md:px-6 md:py-16 lg:grid-cols-2 lg:items-end"
            >
                <div>
                    <h2
                        id="sell-title"
                        class="sign text-5xl text-sun md:text-6xl"
                    >
                        Take a stall at Gooditems
                    </h2>
                    <p
                        class="mt-4 max-w-prose text-lg leading-relaxed text-tarp-soft"
                    >
                        Make or source good things in the Philippines? Apply
                        with your store name and what you sell. Our team reviews
                        every application before your stall opens. You set your
                        prices, ship your own orders, and nobody pays to rank
                        higher.
                    </p>
                </div>
                <div class="lg:justify-self-end">
                    <Link
                        :href="route('sell')"
                        class="sign inline-flex h-14 items-center gap-3 border-board border-ink bg-sun px-6 text-2xl text-ink transition-colors hover:bg-sun-deep"
                    >
                        Apply to sell
                        <ArrowRight class="h-6 w-6" aria-hidden="true" />
                    </Link>
                </div>
            </div>
        </section>
    </StorefrontLayout>
</template>
