<script setup lang="ts">
import StarRating from '@/Components/StarRating.vue';
import type { RatingSummary } from '@/types/storefront';
import { Link } from '@inertiajs/vue3';
import { CreditCard, MapPin, Package } from 'lucide-vue-next';

/**
 * StoreStall – redesigned as a StoreCard.
 * Clean, white card, rounded corners, no awning.
 */
withDefaults(
    defineProps<{
        href: string;
        name: string;
        stall: number;
        town: string;
        sells: string;
        logoUrl?: string | null;
        productsCount?: number | null;
        rating?: RatingSummary | null;
        cod?: boolean;
    }>(),
    { logoUrl: null, productsCount: null, rating: null, cod: true },
);
</script>

<template>
    <article class="card group relative flex flex-col gap-3 p-4">
        <div class="flex items-start gap-4">
            <img
                v-if="logoUrl"
                :src="logoUrl"
                alt=""
                width="64"
                height="64"
                loading="lazy"
                decoding="async"
                class="h-16 w-16 shrink-0 rounded-lg border border-line bg-tile object-contain"
            />
            <div class="min-w-0 flex-1">
                <p class="text-xs text-muted">Stall {{ stall }}</p>
                <h3 class="text-xl font-bold leading-tight">
                    <Link
                        :href="href"
                        class="after:absolute after:inset-0 focus-visible:outline-none group-hover:underline"
                    >
                        {{ name }}
                    </Link>
                </h3>
            </div>
        </div>
        <p class="text-base text-ink">{{ sells }}</p>

        <p v-if="rating" class="flex items-center gap-1.5 text-sm">
            <StarRating :value="rating.average" class="text-xs" />
            <span class="text-xs text-muted">({{ rating.count }})</span>
        </p>

        <ul class="mt-auto space-y-1 pt-2 text-sm text-muted">
            <li class="flex items-center gap-1.5">
                <MapPin class="h-4 w-4 shrink-0" aria-hidden="true" />
                Ships from {{ town }}
            </li>
            <li v-if="productsCount !== null" class="flex items-center gap-1.5">
                <Package class="h-4 w-4 shrink-0" aria-hidden="true" />
                {{
                    productsCount === 0
                        ? 'Stocking the stall'
                        : `${productsCount} ${productsCount === 1 ? 'product' : 'products'}`
                }}
            </li>
            <li v-if="!cod" class="flex items-center gap-1.5 text-brand">
                <CreditCard class="h-4 w-4 shrink-0" aria-hidden="true" />
                Online payment only
            </li>
        </ul>
    </article>
</template>
