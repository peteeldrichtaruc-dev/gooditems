<script setup lang="ts">
import Skeleton from './Skeleton.vue';

/*
 * The shape of a ProductBoard while its data loads. Same frame, strip, photo,
 * and the same type and spacing classes as the real board, with text
 * skeletons in place of the words, so each row is exactly as tall as the
 * real one and nothing jumps when it arrives. Names usually wrap on phones,
 * so the name holds two lines there and one from 640px. Decorative
 * (aria-hidden); the list it's in is aria-busy.
 */
</script>

<template>
    <div class="board flex flex-col" aria-hidden="true">
        <p
            class="flex items-baseline gap-2 bg-ink px-3 py-1.5 text-sm text-board"
        >
            <span class="sign shrink-0 text-base text-sun/40">Stall</span>
            <Skeleton variant="text" tone="dark" class="w-20" />
        </p>
        <div class="border-y-2 border-ink">
            <Skeleton class="aspect-square w-full" />
        </div>
        <div class="flex flex-1 flex-col gap-1 p-3">
            <p class="text-base font-semibold leading-snug">
                <Skeleton variant="text" class="w-11/12" />
                <Skeleton variant="text" class="w-2/3 sm:hidden" />
            </p>
            <div
                class="mt-auto flex flex-col gap-1 pt-2 sm:flex-row sm:items-baseline sm:justify-between sm:gap-2"
            >
                <span class="font-sign text-2xl font-extrabold">
                    <Skeleton variant="text" class="w-24" />
                </span>
                <span class="text-sm">
                    <Skeleton variant="text" class="w-14" />
                </span>
            </div>
        </div>
    </div>
</template>
