<script setup lang="ts">
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StarRating from '@/Components/StarRating.vue';
import type { RatingSummary } from '@/types/storefront';
import { Link } from '@inertiajs/vue3';
import { computed, type Component } from 'vue';

/*
 * A product on its price-tag board: picture, stall, name, stars (once rated),
 * exact price, stock.
 * The whole board is one link (stretched from the name) so it stays a single tab stop.
 */
const props = defineProps<{
    href: string;
    name: string;
    priceCents: number;
    stock: number;
    storeName: string;
    stall: number;
    imageSrc?: string | null;
    imageSrcset?: string | null;
    icon?: Component;
    tone?: 'sun' | 'tarp' | 'kraft' | 'price';
    /** Shown only once the product has ratings. */
    rating?: RatingSummary | null;
}>();

const stockLabel = computed(() => {
    if (props.stock <= 0) return 'Sold out';
    if (props.stock <= 3) return `Only ${props.stock} left`;
    return 'In stock';
});
</script>

<template>
    <article class="board group relative flex flex-col">
        <p
            class="flex items-baseline gap-2 bg-ink px-3 py-1.5 text-sm text-board"
        >
            <span class="sign shrink-0 text-base text-sun"
                >Stall {{ stall }}</span
            >
            <span class="truncate">{{ storeName }}</span>
        </p>
        <div class="border-y-2 border-ink">
            <ProductImage
                :src="imageSrc"
                :srcset="imageSrcset"
                sizes="(min-width: 1024px) 300px, (min-width: 768px) 33vw, 50vw"
                :alt="imageSrc ? name : `${name} (no photo yet)`"
                :icon="icon"
                :tone="tone"
                label="No photo yet"
            />
        </div>
        <div class="flex flex-1 flex-col gap-1 p-3">
            <h3 class="text-balance text-base font-semibold leading-snug">
                <Link
                    :href="href"
                    class="after:absolute after:inset-0 focus-visible:outline-none group-focus-within:underline group-hover:underline"
                >
                    {{ name }}
                </Link>
            </h3>
            <p v-if="rating" class="flex items-center gap-1.5 text-sm">
                <StarRating :value="rating.average" />
                <span aria-hidden="true"
                    >{{ rating.average.toFixed(1) }}
                    <span class="text-board-muted"
                        >({{ rating.count }})</span
                    ></span
                >
                <span class="sr-only"
                    >, {{ rating.count }}
                    {{ rating.count === 1 ? 'rating' : 'ratings' }}</span
                >
            </p>
            <div
                class="mt-auto flex flex-col gap-1 pt-2 sm:flex-row sm:items-baseline sm:justify-between sm:gap-2"
            >
                <Price
                    :cents="priceCents"
                    class="font-sign text-2xl font-extrabold"
                    :class="stock <= 0 ? 'text-board-muted' : 'text-price'"
                />
                <span
                    v-if="stock <= 0"
                    class="self-start bg-ink px-2 py-0.5 text-sm font-semibold text-board sm:self-auto"
                >
                    Sold out
                </span>
                <span
                    v-else
                    class="text-sm"
                    :class="
                        stock <= 3
                            ? 'font-semibold text-price'
                            : 'text-board-muted'
                    "
                >
                    {{ stockLabel }}
                </span>
            </div>
        </div>
    </article>
</template>
