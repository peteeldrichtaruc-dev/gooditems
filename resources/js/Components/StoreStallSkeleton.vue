<script setup lang="ts">
import Skeleton from './Skeleton.vue';

/*
 * The shape of a StoreStall while its data loads: the same tarp strip,
 * awning and type classes as the real stall, with text skeletons in place of
 * the words, so it's exactly as tall. Decorative (aria-hidden); the list it's
 * in is aria-busy.
 */
</script>

<template>
    <div class="board flex flex-col" aria-hidden="true">
        <div
            class="flex items-center justify-between bg-tarp px-3 py-2 text-sun"
        >
            <span class="sign text-lg text-sun/40">Stall</span>
            <span class="text-sm font-semibold">
                <Skeleton variant="text" tone="dark" class="w-28" />
            </span>
        </div>
        <div class="awning-sm" />
        <div class="flex flex-1 flex-col gap-2 p-4 pt-2">
            <p
                class="font-sign text-2xl font-semibold uppercase leading-sign tracking-sign"
            >
                <Skeleton variant="text" class="w-3/4" />
            </p>
            <p class="text-base leading-snug">
                <Skeleton variant="text" class="w-full" />
            </p>
            <p class="mt-auto pt-2 text-sm">
                <Skeleton variant="text" class="w-2/5" />
            </p>
        </div>
    </div>
</template>
