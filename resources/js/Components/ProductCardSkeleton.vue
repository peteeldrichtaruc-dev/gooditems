<script setup lang="ts">
import Skeleton from './Skeleton.vue';

/**
 * ProductCardSkeleton – clean storefront skeleton matching ProductCard.
 */
</script>

<template>
    <div class="card flex flex-col" aria-hidden="true">
        <div class="relative">
            <Skeleton class="aspect-square w-full rounded-xl" />
        </div>
        <div class="flex flex-1 flex-col gap-2 p-3">
            <p class="text-xs">
                <Skeleton variant="text" class="w-32" />
            </p>
            <p class="text-base font-semibold leading-snug">
                <Skeleton variant="text" class="w-11/12" />
                <Skeleton variant="text" class="w-2/3 sm:hidden" />
            </p>
            <div class="mt-auto">
                <span class="text-2xl font-bold">
                    <Skeleton variant="text" class="w-24" />
                </span>
            </div>
        </div>
    </div>
</template>
