<script setup lang="ts">
import { categoryIcon } from '@/Components/categoryIcons';
import EmptyState from '@/Components/EmptyState.vue';
import PageMeta from '@/Components/PageMeta.vue';
import Price from '@/Components/Price.vue';
import ProductBoard from '@/Components/ProductBoard.vue';
import SearchForm from '@/Components/SearchForm.vue';
import StoreStall from '@/Components/StoreStall.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { HomePageProps } from '@/types/storefront';
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeCheck,
    Banknote,
    PackageOpen,
    ShoppingBasket,
    Store,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<HomePageProps>();

const categories = computed(() => props.featuredCategories);

// Image fallback tints cycle so a row of photo-less boards doesn't read as one block.
const tones = ['kraft', 'tarp', 'sun', 'price'] as const;

const basketGroups = computed(() =>
    (props.exampleBasket?.groups ?? []).map((group) => {
        const itemsCents = group.items.reduce(
            (sum, item) => sum + item.price_cents * item.qty,
            0,
        );
        return { ...group, subtotalCents: itemsCents + group.shipping_cents };
    }),
);
const basketTotalCents = computed(() =>
    basketGroups.value.reduce((sum, group) => sum + group.subtotalCents, 0),
);
</script>

<template>
    <PageMeta title="Independent Filipino stores, one basket" :meta="meta" />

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

        <!-- Aisles: one row of aisle signs (replaces the layout's aisle strip on home). Hidden until categories exist. -->
        <nav
            v-if="categories.length"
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
                        class="board sign flex h-11 items-center gap-2 whitespace-nowrap px-3 text-lg transition-colors duration-feedback ease-market hover:bg-sun"
                    >
                        <component
                            :is="categoryIcon(category.icon)"
                            class="h-5 w-5"
                            :stroke-width="1.75"
                            aria-hidden="true"
                        />
                        {{ category.name }}
                    </Link>
                </li>
            </ul>
        </nav>

        <!-- New arrivals: product boards. -->
        <section
            aria-labelledby="fresh-title"
            class="mx-auto max-w-market px-4 pt-6 md:px-6 md:pt-12"
        >
            <h2 id="fresh-title" class="sign text-4xl md:text-5xl">
                Fresh on the boards
            </h2>
            <ul
                v-if="featuredProducts.length"
                v-reveal.stagger
                class="mt-6 grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4"
            >
                <li
                    v-for="(product, i) in featuredProducts"
                    :key="product.slug"
                    class="lift flex"
                >
                    <ProductBoard
                        class="w-full"
                        :href="route('products.show', product.slug)"
                        :name="product.name"
                        :price-cents="product.price_cents"
                        :stock="product.stock"
                        :store-name="product.store.name"
                        :stall="product.store.stall"
                        :image-src="product.image_url"
                        :image-srcset="product.image_srcset"
                        :rating="product.rating"
                        :icon="categoryIcon(product.category_icon)"
                        :tone="tones[i % tones.length]"
                    />
                </li>
            </ul>
            <EmptyState
                v-else
                class="mt-6"
                :icon="PackageOpen"
                title="The boards are still bare"
                body="Nothing is listed yet. Products show up here as soon as the first checked stores start selling."
                :action-href="route('sell')"
                :action-label="`Sell on ${$page.props.appName}`"
            />
        </section>

        <!-- One basket, many stalls: explained, with a worked basket when there are products to build one from. -->
        <section
            aria-labelledby="basket-title"
            class="mx-auto grid max-w-market gap-8 px-4 pt-12 md:px-6 md:pt-16"
            :class="{ 'lg:grid-cols-5 lg:items-start': exampleBasket }"
        >
            <div :class="{ 'lg:col-span-2': exampleBasket }">
                <h2 id="basket-title" class="sign text-4xl md:text-5xl">
                    One basket, many stalls
                </h2>
                <p
                    class="mt-4 max-w-prose text-lg leading-relaxed text-kraft-ink"
                >
                    Fill one basket from as many stalls as you like, then pay
                    once. Each stall packs and ships its own items, so you see
                    each stall’s shipping fee before you pay. Shipping is
                    calculated upfront—no surprise fees at checkout.
                </p>
            </div>
            <figure v-if="exampleBasket" v-reveal class="board lg:col-span-3">
                <figcaption
                    class="flex items-center justify-between border-b-2 border-ink px-4 py-3"
                >
                    <span class="sign text-2xl">For example</span>
                    <span class="text-sm text-board-muted"
                        >One item from each of two stalls</span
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
                                <Price :cents="item.price_cents * item.qty" />
                            </dd>
                        </div>
                        <div
                            class="flex justify-between gap-4 text-board-muted"
                        >
                            <dt>Shipping from this stall</dt>
                            <dd><Price :cents="group.shipping_cents" /></dd>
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
            <h2 id="stalls-title" class="sign text-4xl md:text-5xl">
                Meet the stallholders
            </h2>
            <ul
                v-if="featuredStores.length"
                v-reveal.stagger
                class="mt-6 grid gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-4"
            >
                <li
                    v-for="store in featuredStores"
                    :key="store.slug"
                    class="lift flex"
                >
                    <StoreStall
                        class="w-full"
                        :href="route('stores.show', store.slug)"
                        :name="store.name"
                        :stall="store.stall"
                        :town="store.town"
                        :sells="store.tagline"
                    />
                </li>
            </ul>
            <EmptyState
                v-else
                class="mt-6"
                :icon="Store"
                title="No stalls open yet"
                body="Every store is checked by our team before it opens, so the first stalls take a little time. Make or source good things in the Philippines? Take one of the first stalls."
                :action-href="route('sell')"
                :action-label="`Sell on ${$page.props.appName}`"
            />
        </section>

        <!-- Seller invitation. -->
        <div class="scallop-up mt-16" aria-hidden="true" />
        <section
            aria-labelledby="sell-title"
            class="on-tarp bg-tarp text-board"
        >
            <div
                v-reveal
                class="mx-auto grid max-w-market gap-6 px-4 py-12 md:px-6 md:py-16 lg:grid-cols-2 lg:items-end"
            >
                <div>
                    <h2
                        id="sell-title"
                        class="sign text-5xl text-sun md:text-6xl"
                    >
                        Take a stall at {{ $page.props.appName }}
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
                    <div class="board flex flex-col gap-4 p-5 md:p-6 lg:w-96">
                        <p class="text-base leading-snug">
                            Our team reviews every application before your stall
                            opens.
                        </p>
                        <Link
                            :href="route('sell')"
                            class="sign inline-flex h-14 items-center justify-center gap-3 border-2 border-ink bg-sun px-6 text-2xl text-ink transition-colors hover:bg-sun-deep"
                        >
                            Apply to sell
                            <ArrowRight class="h-6 w-6" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </StorefrontLayout>
</template>
