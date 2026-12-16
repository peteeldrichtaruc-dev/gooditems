<script setup lang="ts">
import { categoryIcon } from '@/Components/categoryIcons';
import EmptyState from '@/Components/EmptyState.vue';
import PageMeta from '@/Components/PageMeta.vue';
import Price from '@/Components/Price.vue';
import ProductBoard from '@/Components/ProductBoard.vue';
import StarRating from '@/Components/StarRating.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { PageMeta as PageMetaProps } from '@/types/storefront';
import type { PublicStore, PublicStoreProduct } from '@/types/vendor';
import { Link } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Banknote,
    CreditCard,
    MapPin,
    Package,
    Pencil,
    Truck,
} from 'lucide-vue-next';

/*
 * A store's public page: banner, the stall sign, who they are, and their
 * products (from chunk 2; an honest empty state until then).
 */
const tones = ['kraft', 'tarp', 'sun', 'price'] as const;

defineProps<{
    store: PublicStore;
    products: PublicStoreProduct[];
    isOwner: boolean;
    meta: PageMetaProps;
}>();
</script>

<template>
    <PageMeta :title="store.name" :meta="meta" />

    <StorefrontLayout>
        <div class="mx-auto max-w-market px-4 pt-6 md:px-6 md:pt-10">
            <div
                v-if="isOwner"
                class="mb-6 flex flex-wrap items-center justify-between gap-3 border-l-4 border-tarp bg-tarp-soft px-4 py-3"
            >
                <p class="font-semibold">
                    This is your store page, as shoppers see it.
                </p>
                <Link
                    :href="route('vendor.store.edit')"
                    class="text-link inline-flex items-center gap-2"
                >
                    <Pencil class="h-4 w-4" aria-hidden="true" />
                    Edit store profile
                </Link>
            </div>

            <div class="board overflow-hidden">
                <img
                    v-if="store.banner_url"
                    :src="store.banner_url"
                    :srcset="store.banner_srcset ?? undefined"
                    sizes="(min-width: 1280px) 1200px, 100vw"
                    alt=""
                    width="1600"
                    height="400"
                    class="aspect-[4/1] w-full border-b-2 border-ink object-cover"
                />
                <div v-else class="awning-sm" aria-hidden="true" />

                <div
                    class="flex flex-col gap-5 p-5 sm:flex-row sm:items-start sm:p-8"
                >
                    <img
                        v-if="store.logo_url"
                        :src="store.logo_url"
                        :alt="`${store.name} logo`"
                        width="96"
                        height="96"
                        class="h-24 w-24 shrink-0 border-2 border-ink object-cover"
                    />
                    <div class="min-w-0 flex-1">
                        <p
                            class="sign inline-block bg-ink px-2 py-1 text-lg text-sun"
                        >
                            Stall {{ store.stall }}
                        </p>
                        <h1 class="sign mt-3 text-4xl md:text-6xl">
                            {{ store.name }}
                        </h1>
                        <p class="mt-2 text-lg font-semibold">
                            {{ store.tagline }}
                        </p>
                        <p
                            v-if="store.rating"
                            class="mt-3 flex flex-wrap items-center gap-2"
                        >
                            <StarRating
                                :value="store.rating.average"
                                size="md"
                            />
                            <span aria-hidden="true" class="font-semibold">{{
                                store.rating.average.toFixed(1)
                            }}</span>
                            <span class="text-board-muted"
                                >from {{ store.rating.count }}
                                {{
                                    store.rating.count === 1
                                        ? 'rating'
                                        : 'ratings'
                                }}
                                across its products</span
                            >
                        </p>
                        <ul
                            class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-board-muted"
                        >
                            <li class="flex items-center gap-2">
                                <MapPin
                                    class="h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                Ships from {{ store.town }}
                            </li>
                            <li class="flex items-center gap-2">
                                <BadgeCheck
                                    class="h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                Checked by {{ $page.props.appName }}
                            </li>
                            <li
                                v-if="store.shipping_fee_cents !== null"
                                class="flex items-center gap-2"
                            >
                                <Truck
                                    class="h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>
                                    <template
                                        v-if="store.shipping_fee_cents === 0"
                                        >Free shipping</template
                                    >
                                    <template v-else>
                                        <Price
                                            :cents="store.shipping_fee_cents"
                                        />
                                        shipping per order
                                    </template>
                                </span>
                            </li>
                            <li class="flex items-center gap-2">
                                <component
                                    :is="store.cod ? Banknote : CreditCard"
                                    class="h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{
                                    store.cod
                                        ? 'Cash on Delivery available'
                                        : 'Online payment only'
                                }}
                            </li>
                        </ul>
                        <p
                            class="mt-5 max-w-prose whitespace-pre-line leading-relaxed"
                        >
                            {{ store.description }}
                        </p>
                    </div>
                </div>
            </div>

            <section aria-labelledby="products-title" class="mt-12">
                <h2 id="products-title" class="sign text-4xl md:text-5xl">
                    On the boards
                </h2>
                <ul
                    v-if="products.length"
                    v-reveal.stagger
                    class="mt-6 grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4"
                >
                    <li
                        v-for="(product, i) in products"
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
                    :icon="Package"
                    title="Stocking the stall"
                    :body="`${store.name} is setting out their first products. Check back soon.`"
                />
            </section>
        </div>
    </StorefrontLayout>
</template>
