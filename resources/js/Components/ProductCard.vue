<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StarRating from '@/Components/StarRating.vue';
import type { RatingSummary } from '@/types/storefront';
import { Link, router } from '@inertiajs/vue3';
import { Check, LoaderCircle, ShoppingBasket } from 'lucide-vue-next';
import type { Component } from 'vue';
import { ref } from 'vue';

/**
 * ProductCard – clean storefront version of the previous ProductBoard.
 *
 * • A soft‑grey rounded image tile.
 * • Store name, product name.
 * • Optional rating summary.
 * • Price in ink.
 * • Stock badge (Sold out / Only N left).
 * • Optional "Add to basket" button, pill styled.
 */
export interface ProductCardProps {
    href: string;
    name: string;
    priceCents: number;
    stock: number;
    storeName: string;
    stall: number;
    imageSrc?: string | null;
    imageSrcset?: string | null;
    icon?: Component;
    /** Shown only once the product has ratings. */
    rating?: RatingSummary | null;
    /** Whether the card should show the add-to‑basket button. */
    canAdd?: boolean;
    /** Optional add‑to‑basket URL (if different from product show). */
    addToBasketHref?: string;
}
const props = withDefaults(defineProps<ProductCardProps>(), {
    canAdd: true,
});

const adding = ref(false);
const added = ref(false);
let addedTimer: ReturnType<typeof setTimeout> | undefined;

function addToBasket() {
    if (adding.value || !props.addToBasketHref) return;
    adding.value = true;
    router.post(
        props.addToBasketHref,
        { quantity: 1 },
        {
            preserveScroll: true,
            onSuccess: () => {
                added.value = true;
                clearTimeout(addedTimer);
                addedTimer = setTimeout(() => (added.value = false), 2000);
            },
            onFinish: () => (adding.value = false),
        },
    );
}
</script>

<template>
    <div class="card group relative flex flex-col">
        <!-- Top badge for stock status – overlay over the card header area -->
        <div v-if="stock <= 0 || stock <= 3" class="absolute left-2 top-2 z-10">
            <Badge v-if="stock <= 0" tone="ink" class="">Sold out</Badge>
            <Badge v-else-if="stock <= 3" tone="warning" class=""
                >Only {{ stock }} left</Badge
            >
        </div>
        <div class="relative">
            <Link
                :href="props.href"
                class="block focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
            >
                <ProductImage
                    :src="props.imageSrc"
                    :srcset="props.imageSrcset"
                    class="rounded-xl"
                    sizes="(min-width: 1024px) 300px, (min-width: 768px) 33vw, 50vw"
                    :alt="
                        props.imageSrc
                            ? props.name
                            : `${props.name} (no photo yet)`
                    "
                    :icon="props.icon"
                    label="No photo yet"
                />
            </Link>
        </div>
        <div class="flex flex-1 flex-col gap-2 p-3">
            <p class="text-xs text-muted">
                Stall {{ props.stall }} • {{ props.storeName }}
            </p>
            <h3 class="text-base font-semibold leading-snug">
                <Link
                    :href="props.href"
                    class="focus-within:underline group-hover:underline"
                >
                    {{ props.name }}
                </Link>
            </h3>
            <p v-if="props.rating" class="flex items-center gap-1.5 text-sm">
                <StarRating :value="props.rating.average" class="text-xs" />
                <span aria-hidden="true">
                    {{ props.rating.average.toFixed(1) }}
                    <span class="text-muted">({{ props.rating.count }})</span>
                </span>
                <span class="sr-only"
                    >, {{ props.rating.count }}
                    {{ props.rating.count === 1 ? 'rating' : 'ratings' }}</span
                >
            </p>
            <div
                class="mt-auto flex flex-col sm:flex-row sm:items-baseline sm:justify-between sm:gap-2"
            >
                <Price
                    :cents="props.priceCents"
                    class="text-2xl font-bold"
                    :class="{
                        'text-muted': props.stock <= 0,
                        'text-ink': props.stock > 0,
                    }"
                />
            </div>
            <div
                v-if="props.canAdd && props.stock > 0 && props.addToBasketHref"
                class="mt-2"
            >
                <button
                    type="button"
                    :disabled="adding"
                    @click.stop="addToBasket"
                    :aria-busy="adding || undefined"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-full border bg-brand px-4 font-semibold text-white transition-colors duration-feedback ease-ui hover:bg-brand-deep disabled:cursor-wait"
                >
                    <LoaderCircle
                        v-if="adding"
                        class="h-5 w-5 shrink-0 motion-safe:animate-spin motion-reduce:animate-none"
                        aria-hidden="true"
                    />
                    <template v-if="!adding">
                        <Check
                            v-if="added"
                            class="h-5 w-5"
                            aria-hidden="true"
                        />
                        <ShoppingBasket
                            v-else
                            class="h-5 w-5"
                            aria-hidden="true"
                        />
                    </template>
                    {{ adding ? 'Adding…' : added ? 'Added' : 'Add to basket' }}
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Ensure the badge overlay stays on top of the image */
.card .badge {
    z-index: 10;
}
</style>
