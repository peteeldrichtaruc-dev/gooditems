<script setup lang="ts">
import { categoryIcon } from '@/Components/categoryIcons';
import EmptyState from '@/Components/EmptyState.vue';
import PageMeta from '@/Components/PageMeta.vue';
import Price from '@/Components/Price.vue';
import ProductCard from '@/Components/ProductCard.vue';
import SearchForm from '@/Components/SearchForm.vue';
import StoreStall from '@/Components/StoreStall.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { HomePageProps } from '@/types/storefront';
import { Link } from '@inertiajs/vue3';
import { PackageOpen } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<HomePageProps>();

const categories = computed(() => props.featuredCategories);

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
            class="mx-auto max-w-page px-4 pb-6 pt-6 text-center md:px-6 md:pb-10 md:pt-12"
        >
            <h1 id="hero-title" class="heading text-4xl text-ink md:text-6xl">
                Gooditems — a marketplace of checked independent Filipino
                stores.
            </h1>
            <p
                class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-muted md:text-xl"
            >
                Independent Filipino stores, each one checked by our team. Fill
                one cart from many stalls and pay once.
            </p>
            <div class="mx-auto mt-8 max-w-lg">
                <SearchForm size="lg" />
            </div>
        </section>

        <!-- Aisles: one row of aisle signs. -->
        <nav
            v-if="categories.length"
            aria-labelledby="aisles-title"
            class="mx-auto max-w-page py-6 md:px-6"
        >
            <h2 id="aisles-title" class="sr-only">Aisles</h2>
            <ul
                class="scroll-cue flex justify-center gap-3 overflow-x-auto px-4 pb-2 md:flex-wrap md:px-0"
            >
                <li
                    v-for="category in categories"
                    :key="category.slug"
                    class="shrink-0"
                >
                    <Link
                        :href="route('categories.show', category.slug)"
                        class="flex h-11 items-center gap-2 rounded-full border border-line bg-surface px-4 text-sm font-semibold text-ink transition-colors hover:bg-tile"
                    >
                        <component
                            :is="categoryIcon(category.icon)"
                            class="h-4 w-4"
                            :stroke-width="1.75"
                            aria-hidden="true"
                        />
                        {{ category.name }}
                    </Link>
                </li>
            </ul>
        </nav>

        <!-- New arrivals: product cards. -->
        <section
            aria-labelledby="fresh-title"
            class="mx-auto max-w-page px-4 pt-6 md:px-6 md:pt-12"
        >
            <h2 id="fresh-title" class="heading text-3xl md:text-4xl">
                Fresh arrivals
            </h2>
            <ul
                v-if="featuredProducts.length"
                v-reveal.stagger
                class="mt-6 grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4"
            >
                <li
                    v-for="product in featuredProducts"
                    :key="product.slug"
                    class="flex"
                >
                    <ProductCard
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
            class="mx-auto grid max-w-page gap-8 px-4 pt-12 md:px-6 md:pt-16 lg:grid-cols-2 lg:items-start"
        >
            <div>
                <h2 id="basket-title" class="heading text-3xl md:text-4xl">
                    One cart, many stalls
                </h2>
                <p class="mt-4 max-w-prose text-lg leading-relaxed text-muted">
                    Fill one cart from as many stalls as you like, then pay
                    once. Each stall packs and ships its own items, so you see
                    each stall’s shipping fee before you pay. Shipping is
                    calculated upfront—no surprise fees at checkout.
                </p>
            </div>
            <figure v-if="exampleBasket" v-reveal class="card p-6">
                <figcaption
                    class="mb-4 flex items-center justify-between border-b border-line pb-4"
                >
                    <span class="heading text-lg">For example</span>
                </figcaption>
                <div
                    v-for="group in basketGroups"
                    :key="group.store.slug"
                    class="mb-4 border-b border-line pb-4 last:mb-0 last:border-0"
                >
                    <p
                        class="text-xs font-semibold uppercase tracking-wide text-muted"
                    >
                        {{ group.store.name }}
                    </p>
                    <dl class="mt-2 space-y-1">
                        <div
                            v-for="item in group.items"
                            :key="item.name"
                            class="flex justify-between gap-4 text-sm"
                        >
                            <dt>{{ item.name }} × {{ item.qty }}</dt>
                            <dd>
                                <Price :cents="item.price_cents * item.qty" />
                            </dd>
                        </div>
                    </dl>
                </div>
                <div
                    class="flex items-baseline justify-between gap-4 border-t border-line pt-4"
                >
                    <span class="heading text-lg">Total</span>
                    <Price
                        :cents="basketTotalCents"
                        class="text-2xl font-bold text-ink"
                    />
                </div>
            </figure>
        </section>

        <!-- Featured stores. -->
        <section
            aria-labelledby="stalls-title"
            class="mx-auto max-w-page px-4 py-12 md:px-6 md:py-16"
        >
            <h2 id="stalls-title" class="heading text-3xl md:text-4xl">
                Featured stalls
            </h2>
            <ul
                v-if="featuredStores.length"
                v-reveal.stagger
                class="mt-6 grid gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-4"
            >
                <li
                    v-for="store in featuredStores"
                    :key="store.slug"
                    class="flex"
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
        </section>

        <!-- Seller invitation. -->
        <section
            aria-labelledby="sell-title"
            class="mt-12 bg-tile py-12 md:py-16"
        >
            <div v-reveal class="mx-auto max-w-3xl px-4 text-center">
                <h2
                    id="sell-title"
                    class="heading text-3xl text-ink md:text-5xl"
                >
                    Take a stall at {{ $page.props.appName }}
                </h2>
                <p class="mt-4 text-lg leading-relaxed text-muted">
                    Make or source good things in the Philippines? Apply with
                    your store name and what you sell. Our team reviews every
                    application before your stall opens.
                </p>
                <div class="mt-8">
                    <Link
                        :href="route('sell')"
                        class="inline-flex h-12 items-center justify-center rounded-full bg-brand px-8 font-semibold text-white transition-colors hover:bg-brand-deep"
                    >
                        Apply to sell
                    </Link>
                </div>
            </div>
        </section>
    </StorefrontLayout>
</template>
