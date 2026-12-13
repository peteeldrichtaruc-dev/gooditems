<script setup lang="ts">
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import { Link } from '@inertiajs/vue3';
import { computed, type Component } from 'vue';

/*
 * A product on its price-tag board: picture, stall, name, exact price, stock.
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
    icon?: Component;
    tone?: 'sun' | 'tarp' | 'kraft' | 'price';
    sample?: boolean;
}>();

const stockLabel = computed(() => {
    if (props.stock <= 0) return 'Sold out';
    if (props.stock <= 3) return `Only ${props.stock} left`;
    return 'In stock';
});
</script>

<template>
    <article
        class="board group relative flex flex-col transition-shadow focus-within:shadow-lift hover:shadow-lift"
    >
        <p
            class="flex items-baseline gap-2 bg-ink px-3 py-1.5 text-sm text-board"
        >
            <span class="sign shrink-0 text-base text-sun"
                >Stall {{ stall }}</span
            >
            <span class="truncate">{{ storeName }}</span>
        </p>
        <div class="border-y-board border-ink">
            <ProductImage
                :src="imageSrc"
                :alt="sample ? `Sample photo placeholder for ${name}` : name"
                :icon="icon"
                :tone="tone"
                :label="sample ? 'Sample · photo coming' : undefined"
            />
        </div>
        <div class="flex flex-1 flex-col gap-1 p-3">
            <h3 class="text-base font-semibold leading-snug">
                <Link
                    :href="href"
                    class="after:absolute after:inset-0 focus-visible:outline-none group-focus-within:underline group-hover:underline"
                >
                    {{ name }}
                </Link>
            </h3>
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
