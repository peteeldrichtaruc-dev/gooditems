<script setup lang="ts">
import { announce } from '@/announcer';
import Button from '@/Components/Button.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import PageMeta from '@/Components/PageMeta.vue';
import Price from '@/Components/Price.vue';
import ProductBoard from '@/Components/ProductBoard.vue';
import ProductBoardSkeleton from '@/Components/ProductBoardSkeleton.vue';
import ProductImage from '@/Components/ProductImage.vue';
import ProductReviews from '@/Components/ProductReviews.vue';
import QuantityInput from '@/Components/QuantityInput.vue';
import StarRating from '@/Components/StarRating.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { ProductPageProps } from '@/types/storefront';
import { Deferred, Link, useForm } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Banknote,
    Check,
    ChevronRight,
    Clock,
    CreditCard,
    MapPin,
    Pencil,
    RotateCcw,
    ShoppingBasket,
    Store,
    Truck,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

/*
 * A product's page: photos, the price tag, stock, the stall that sells it,
 * and more from the same aisle. The price tag holds the quantity and "Add to
 * basket"; the server re-checks stock, visibility and ownership on every add.
 */
const props = defineProps<ProductPageProps>();

const tones = ['kraft', 'tarp', 'sun', 'price'] as const;

const shown = ref(0);
const photo = computed(() => props.product.images[shown.value] ?? null);
const icon = computed(() => categoryIcon(props.product.category_icon));

const soldOut = computed(() => props.product.stock <= 0);
const stockLabel = computed(() => {
    if (soldOut.value) return 'Sold out';
    if (props.product.stock <= 3) return `Only ${props.product.stock} left`;
    return 'In stock';
});

// What's left to add: stock minus what's already in the basket.
const addable = computed(() =>
    Math.max(0, props.product.stock - props.inBasket),
);

const form = useForm({ quantity: 1 });
watch(addable, (max) => {
    if (max > 0 && form.quantity > max) form.quantity = max;
});

// "Added" for about 2 seconds after a successful add (DESIGN.md › Motion).
const added = ref(false);
let addedTimer: ReturnType<typeof setTimeout> | undefined;
onBeforeUnmount(() => clearTimeout(addedTimer));

function addToBasket() {
    if (form.processing) return;
    const quantity = form.quantity;
    form.post(route('basket.items.store', props.product.slug), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            added.value = true;
            announce(`Added ${quantity} to your basket.`);
            clearTimeout(addedTimer);
            addedTimer = setTimeout(() => (added.value = false), 2000);
        },
    });
}
</script>

<template>
    <PageMeta :title="product.name" :meta="meta" />

    <StorefrontLayout>
        <div class="mx-auto max-w-market px-4 pt-4 md:px-6 md:pt-8">
            <nav aria-label="Breadcrumb">
                <ol
                    class="flex flex-wrap items-center gap-1 text-sm text-kraft-ink"
                >
                    <li>
                        <Link
                            :href="route('home')"
                            class="underline-offset-4 hover:underline"
                            >Home</Link
                        >
                    </li>
                    <li
                        v-for="crumb in product.trail"
                        :key="crumb.slug"
                        class="flex items-center gap-1"
                    >
                        <ChevronRight class="h-4 w-4" aria-hidden="true" />
                        <Link
                            :href="route('categories.show', crumb.slug)"
                            class="underline-offset-4 hover:underline"
                            >{{ crumb.name }}</Link
                        >
                    </li>
                </ol>
            </nav>

            <div
                class="mt-4 grid gap-6 md:grid-cols-2 md:items-start lg:gap-10"
            >
                <!-- Photos -->
                <section aria-label="Photos" class="space-y-3">
                    <div class="board overflow-hidden">
                        <ProductImage
                            :src="photo?.url"
                            :srcset="photo?.srcset"
                            sizes="(min-width: 1280px) 600px, (min-width: 768px) 50vw, 100vw"
                            :alt="
                                photo?.alt ?? `${product.name} (no photo yet)`
                            "
                            :icon="icon"
                            tone="kraft"
                            eager
                            label="No photo yet"
                        />
                    </div>
                    <ul
                        v-if="product.images.length > 1"
                        class="flex flex-wrap gap-2"
                    >
                        <li
                            v-for="(image, i) in product.images"
                            :key="image.url"
                        >
                            <button
                                type="button"
                                class="block h-16 w-16 border-2 bg-board sm:h-20 sm:w-20"
                                :class="
                                    shown === i
                                        ? 'border-ink'
                                        : 'border-transparent opacity-80 hover:border-ink/40 hover:opacity-100'
                                "
                                :aria-pressed="shown === i"
                                @click="shown = i"
                            >
                                <img
                                    :src="image.thumb_url"
                                    alt=""
                                    width="80"
                                    height="80"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                                <span class="sr-only"
                                    >Show photo {{ i + 1 }} of
                                    {{ product.images.length }}</span
                                >
                            </button>
                        </li>
                    </ul>
                </section>

                <!-- The price tag -->
                <div class="space-y-6">
                    <div>
                        <Link
                            :href="route('stores.show', product.store.slug)"
                            class="inline-flex items-baseline gap-2 bg-ink px-2 py-1 text-sm text-board hover:underline"
                        >
                            <span class="sign text-base text-sun"
                                >Stall {{ product.store.stall }}</span
                            >
                            {{ product.store.name }}
                        </Link>
                        <h1
                            class="sign mt-3 text-balance text-4xl leading-none md:text-5xl"
                        >
                            {{ product.name }}
                        </h1>
                        <a
                            v-if="rating"
                            href="#reviews"
                            class="mt-3 inline-flex min-h-11 items-center gap-2 underline-offset-4 hover:underline"
                        >
                            <StarRating :value="rating.average" size="md" />
                            <span aria-hidden="true" class="font-semibold">{{
                                rating.average.toFixed(1)
                            }}</span>
                            <span class="text-kraft-ink"
                                >{{ rating.count }}
                                {{
                                    rating.count === 1 ? 'rating' : 'ratings'
                                }}</span
                            >
                        </a>
                    </div>

                    <!--
                        The price tag: price and stock on a board (price red needs
                        the light board for contrast). Shoppers choose a quantity
                        on the same tag; the seller gets an edit note instead.
                    -->
                    <div class="board space-y-4 p-5">
                        <div
                            class="flex flex-wrap items-baseline gap-x-4 gap-y-1"
                        >
                            <Price
                                :cents="product.price_cents"
                                class="font-sign text-4xl font-extrabold"
                                :class="
                                    soldOut ? 'text-board-muted' : 'text-price'
                                "
                            />
                            <span
                                v-if="product.compare_at_cents"
                                class="text-lg text-board-muted"
                            >
                                <span class="sr-only">Was </span>
                                <Price
                                    :cents="product.compare_at_cents"
                                    class="line-through"
                                />
                            </span>
                            <span
                                v-if="soldOut"
                                class="bg-ink px-2 py-0.5 text-sm font-semibold text-board"
                                >Sold out</span
                            >
                            <span
                                v-else
                                :class="
                                    product.stock <= 3
                                        ? 'font-semibold text-price'
                                        : 'text-board-muted'
                                "
                                >{{ stockLabel }}</span
                            >
                        </div>
                        <template v-if="!(can.edit && editUrl)">
                            <!-- The stall can't take orders yet (no shipping fee). -->
                            <p
                                v-if="!can.addToBasket"
                                class="flex items-start gap-2"
                            >
                                <Clock
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>
                                    <span class="font-semibold"
                                        >Not taking orders yet.</span
                                    >
                                    {{ product.store.name }} is still setting up
                                    shipping. Check back soon.
                                </span>
                            </p>
                            <p v-else-if="soldOut" class="text-board-muted">
                                None left right now. More from
                                {{ product.store.name }} is below.
                            </p>
                            <p v-else-if="addable === 0" class="font-semibold">
                                All {{ product.stock }} are in your basket.
                                <Link :href="route('basket')" class="text-link"
                                    >View basket</Link
                                >
                            </p>
                            <form
                                v-else
                                class="space-y-3"
                                novalidate
                                @submit.prevent="addToBasket"
                            >
                                <div class="flex flex-wrap items-end gap-3">
                                    <QuantityInput
                                        v-model="form.quantity"
                                        :max="addable"
                                    />
                                    <Button
                                        type="submit"
                                        :loading="form.processing"
                                        loading-label="Adding…"
                                        class="min-w-48"
                                    >
                                        <span
                                            v-if="added"
                                            class="inline-flex items-center gap-2"
                                        >
                                            <Check
                                                class="h-5 w-5"
                                                aria-hidden="true"
                                            />
                                            Added
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-2"
                                        >
                                            <ShoppingBasket
                                                class="h-5 w-5"
                                                aria-hidden="true"
                                            />
                                            Add to basket
                                        </span>
                                    </Button>
                                </div>
                                <p
                                    v-if="form.errors.quantity"
                                    role="alert"
                                    class="font-semibold text-price"
                                >
                                    {{ form.errors.quantity }}
                                </p>
                                <p v-if="inBasket > 0" class="text-board-muted">
                                    You have {{ inBasket }} in your basket.
                                    <Link
                                        :href="route('basket')"
                                        class="text-link text-ink"
                                        >View basket</Link
                                    >
                                </p>
                            </form>
                        </template>
                    </div>

                    <!-- Seller's own product: no buying, a way to edit. -->
                    <div
                        v-if="can.edit && editUrl"
                        class="flex flex-wrap items-center justify-between gap-3 border-l-4 border-tarp bg-tarp-soft px-4 py-3"
                    >
                        <p class="font-semibold">
                            This is your product. Shoppers see this page.
                        </p>
                        <Link
                            :href="editUrl"
                            class="text-link inline-flex items-center gap-2"
                        >
                            <Pencil class="h-4 w-4" aria-hidden="true" />
                            Edit product
                        </Link>
                    </div>

                    <ul class="space-y-2 text-kraft-ink">
                        <li class="flex items-start gap-2">
                            <Truck
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span v-if="product.store.shipping_fee_cents === 0">
                                Free shipping from {{ product.store.name }}
                            </span>
                            <span
                                v-else-if="
                                    product.store.shipping_fee_cents !== null
                                "
                            >
                                <Price
                                    :cents="product.store.shipping_fee_cents"
                                />
                                shipping per order from
                                {{ product.store.name }}, however many of their
                                items you buy
                            </span>
                            <span v-else>Shipping fee shown at checkout</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <component
                                :is="product.store.cod ? Banknote : CreditCard"
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span v-if="product.store.cod"
                                >Cash on Delivery available, or pay online</span
                            >
                            <span v-else
                                >Online payment only:
                                {{ $page.props.onlinePayment.summary }}</span
                            >
                        </li>
                        <li class="flex items-start gap-2">
                            <MapPin
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            Ships from {{ product.store.town }}
                        </li>
                        <li class="flex items-start gap-2">
                            <BadgeCheck
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            Stall checked by {{ $page.props.appName }}
                        </li>
                        <li class="flex items-start gap-2">
                            <RotateCcw
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >{{ reportDays }}-day problem reporting ·
                                <Link
                                    :href="route('legal.refunds')"
                                    class="text-link text-ink"
                                    >Returns &amp; refunds</Link
                                ></span
                            >
                        </li>
                    </ul>

                    <section
                        v-if="product.description"
                        aria-labelledby="about-title"
                    >
                        <h2 id="about-title" class="sign text-2xl">About it</h2>
                        <p
                            class="mt-2 max-w-prose whitespace-pre-line leading-relaxed"
                        >
                            {{ product.description }}
                        </p>
                    </section>

                    <!-- The stall that sells it -->
                    <section
                        aria-labelledby="stall-title"
                        class="board flex items-center gap-4 p-4"
                    >
                        <img
                            v-if="product.store.logo_url"
                            :src="product.store.logo_url"
                            :alt="`${product.store.name} logo`"
                            width="64"
                            height="64"
                            loading="lazy"
                            class="h-16 w-16 shrink-0 border-2 border-ink object-cover"
                        />
                        <span
                            v-else
                            class="flex h-16 w-16 shrink-0 items-center justify-center border-2 border-ink bg-sun/30"
                            aria-hidden="true"
                        >
                            <Store class="h-7 w-7" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="stall-title" class="font-semibold">
                                Sold by {{ product.store.name }}
                            </h2>
                            <p class="text-sm text-board-muted">
                                Stall {{ product.store.stall }} ·
                                {{ product.store.town }}
                            </p>
                        </div>
                        <Link
                            :href="route('stores.show', product.store.slug)"
                            class="text-link shrink-0"
                            >Visit the stall</Link
                        >
                    </section>
                </div>
            </div>

            <ProductReviews
                :rating="rating"
                :reviews="reviews"
                :store-name="product.store.name"
            />

            <!--
                Related products are deferred: they load right after the page.
                Until then the section holds four skeleton boards in the same
                grid, so nothing below moves when they arrive. If the aisle has
                nothing else, the section goes away.
            -->
            <section
                v-if="hasRelated && (related === undefined || related.length)"
                aria-labelledby="related-title"
                class="mt-14"
            >
                <h2 id="related-title" class="sign text-4xl md:text-5xl">
                    More from this aisle
                </h2>
                <Deferred data="related">
                    <template #fallback>
                        <ul
                            class="mt-6 grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4"
                            aria-busy="true"
                        >
                            <li v-for="n in 4" :key="n" class="flex">
                                <ProductBoardSkeleton class="w-full" />
                            </li>
                        </ul>
                        <p class="sr-only" role="status">
                            Loading more from this aisle…
                        </p>
                    </template>

                    <ul
                        v-reveal.stagger
                        class="mt-6 grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4"
                    >
                        <li
                            v-for="(item, i) in related"
                            :key="item.slug"
                            class="lift flex"
                        >
                            <ProductBoard
                                class="w-full"
                                :href="route('products.show', item.slug)"
                                :name="item.name"
                                :price-cents="item.price_cents"
                                :stock="item.stock"
                                :store-name="item.store.name"
                                :stall="item.store.stall"
                                :image-src="item.image_url"
                                :image-srcset="item.image_srcset"
                                :rating="item.rating"
                                :icon="categoryIcon(item.category_icon)"
                                :tone="tones[i % tones.length]"
                            />
                        </li>
                    </ul>
                </Deferred>
            </section>
        </div>
    </StorefrontLayout>
</template>
