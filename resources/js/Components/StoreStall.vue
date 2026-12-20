<script setup lang="ts">
import StarRating from '@/Components/StarRating.vue';
import type { RatingSummary } from '@/types/storefront';
import { Link } from '@inertiajs/vue3';
import { BadgeCheck, CreditCard, MapPin, Package } from 'lucide-vue-next';

/*
 * A store shown as its market stall: numbered sign, who they are, where they
 * ship from. The Stalls page adds the logo, how much is on the boards, the
 * rating and the payment note; the home page leaves them out.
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
        /** False shows "Online payment only". */
        cod?: boolean;
    }>(),
    { logoUrl: null, productsCount: null, rating: null, cod: true },
);
</script>

<template>
    <article class="board group relative flex flex-col">
        <div
            class="flex items-center justify-between bg-tarp px-3 py-2 text-sun"
        >
            <span class="sign text-lg">Stall {{ stall }}</span>
            <span
                class="flex items-center gap-1 text-sm font-semibold text-board"
            >
                <BadgeCheck class="h-4 w-4 text-sun" aria-hidden="true" />
                Checked by {{ $page.props.appName }}
            </span>
        </div>
        <div class="awning-sm" aria-hidden="true" />
        <div class="flex flex-1 flex-col gap-2 p-4 pt-2">
            <div class="flex items-start gap-3">
                <img
                    v-if="logoUrl"
                    :src="logoUrl"
                    alt=""
                    width="64"
                    height="64"
                    loading="lazy"
                    decoding="async"
                    class="mt-1 h-16 w-16 shrink-0 border border-board-line bg-board object-contain"
                />
                <h3
                    class="min-w-0 font-sign text-2xl font-semibold uppercase leading-sign tracking-sign"
                >
                    <Link
                        :href="href"
                        class="after:absolute after:inset-0 focus-visible:outline-none group-focus-within:underline group-hover:underline"
                    >
                        {{ name }}
                    </Link>
                </h3>
            </div>
            <p class="text-base leading-snug">{{ sells }}</p>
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
            <ul class="mt-auto space-y-1 pt-2 text-sm text-board-muted">
                <li class="flex items-center gap-1">
                    <MapPin class="h-4 w-4 shrink-0" aria-hidden="true" />
                    Ships from {{ town }}
                </li>
                <li
                    v-if="productsCount !== null"
                    class="flex items-center gap-1"
                >
                    <Package class="h-4 w-4 shrink-0" aria-hidden="true" />
                    {{
                        productsCount === 0
                            ? 'Stocking the stall'
                            : `${productsCount} ${productsCount === 1 ? 'product' : 'products'}`
                    }}
                </li>
                <li v-if="!cod" class="flex items-center gap-1">
                    <CreditCard class="h-4 w-4 shrink-0" aria-hidden="true" />
                    Online payment only
                </li>
            </ul>
        </div>
    </article>
</template>
