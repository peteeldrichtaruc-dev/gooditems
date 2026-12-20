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
    Facebook,
    Instagram,
    MapPin,
    Package,
    Pencil,
    Truck,
    Twitter,
} from 'lucide-vue-next';
import { ref } from 'vue';

const copied = ref(false);
let copiedTimer: ReturnType<typeof setTimeout> | undefined;

/** Opens a share dialog for Facebook or X in a new window. Runs on click only, so it is SSR-safe. */
function shareTo(network: 'facebook' | 'x') {
    const url = encodeURIComponent(window.location.href);
    const text = encodeURIComponent(props.store.name);
    const target =
        network === 'facebook'
            ? `https://www.facebook.com/sharer/sharer.php?u=${url}`
            : `https://x.com/intent/tweet?url=${url}&text=${text}`;
    window.open(target, '_blank', 'noopener,noreferrer');
}

/** Instagram and TikTok have no share link, so this copies the address to paste into a post or video. */
async function copyLink() {
    try {
        await navigator.clipboard.writeText(window.location.href);
        copied.value = true;
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => (copied.value = false), 3000);
    } catch {
        // Clipboard access can be blocked; the address bar still has the link.
    }
}

/*
 * A store's public page: banner, the stall sign, who they are, and their
 * products (from chunk 2; an honest empty state until then).
 */
const tones = ['kraft', 'tarp', 'sun', 'price'] as const;

const props = defineProps<{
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
                    <div
                        class="flex flex-col items-start gap-2 sm:shrink-0 sm:items-end"
                    >
                        <p class="text-sm font-semibold">Share this stall</p>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                aria-label="Share on Facebook"
                                title="Share on Facebook"
                                class="flex h-11 w-11 items-center justify-center border-2 border-ink bg-board text-ink transition-colors hover:bg-board-line focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                @click="shareTo('facebook')"
                            >
                                <Facebook class="h-5 w-5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                aria-label="Share on X"
                                title="Share on X"
                                class="flex h-11 w-11 items-center justify-center border-2 border-ink bg-board text-ink transition-colors hover:bg-board-line focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                @click="shareTo('x')"
                            >
                                <Twitter class="h-5 w-5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                aria-label="Copy link for Instagram"
                                title="Copy link for Instagram"
                                class="flex h-11 w-11 items-center justify-center border-2 border-ink bg-board text-ink transition-colors hover:bg-board-line focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                @click="copyLink"
                            >
                                <Instagram class="h-5 w-5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                aria-label="Copy link for TikTok"
                                title="Copy link for TikTok"
                                class="flex h-11 w-11 items-center justify-center border-2 border-ink bg-board text-ink transition-colors hover:bg-board-line focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                @click="copyLink"
                            >
                                <svg
                                    class="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                    focusable="false"
                                >
                                    <path
                                        d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"
                                    />
                                </svg>
                            </button>
                        </div>
                        <p
                            class="min-h-5 text-sm text-board-muted"
                            role="status"
                        >
                            {{
                                copied
                                    ? 'Link copied. Paste it into your post or video.'
                                    : ''
                            }}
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
