<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BadgeCheck, MapPin } from 'lucide-vue-next';

/* A store shown as its market stall: numbered sign, who they are, where they ship from. */
defineProps<{
    href: string;
    name: string;
    stall: number;
    town: string;
    sells: string;
}>();
</script>

<template>
    <article
        class="board group relative flex flex-col transition-shadow focus-within:shadow-lift hover:shadow-lift"
    >
        <div
            class="flex items-center justify-between bg-tarp px-3 py-2 text-sun"
        >
            <span class="sign text-xl">Stall {{ stall }}</span>
            <span
                class="flex items-center gap-1 text-sm font-semibold text-board"
            >
                <BadgeCheck class="h-4 w-4 text-sun" aria-hidden="true" />
                Checked by Gooditems
            </span>
        </div>
        <div class="awning-sm" aria-hidden="true" />
        <div class="flex flex-1 flex-col gap-2 p-4 pt-2">
            <h3 class="sign text-3xl">
                <Link
                    :href="href"
                    class="after:absolute after:inset-0 focus-visible:outline-none group-focus-within:underline group-hover:underline"
                >
                    {{ name }}
                </Link>
            </h3>
            <p class="text-base leading-snug">{{ sells }}</p>
            <p
                class="mt-auto flex items-center gap-1 pt-2 text-sm text-board-muted"
            >
                <MapPin class="h-4 w-4" aria-hidden="true" />
                Ships from {{ town }}
            </p>
        </div>
    </article>
</template>
