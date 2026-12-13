<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import type { Component } from 'vue';

/*
 * An empty stall being set up: the awning is up, the table is bare (dashed
 * outline on kraft, not a board), with a plain message and one action.
 * See DESIGN.md › Components › Empty state.
 */
defineProps<{
    icon: Component;
    title: string;
    body: string;
    actionHref?: string;
    actionLabel?: string;
}>();
</script>

<template>
    <div class="border-board border-dashed border-kraft-deep">
        <div class="awning-sm" aria-hidden="true" />
        <div
            class="flex flex-col items-start gap-4 px-5 pb-8 pt-6 md:flex-row md:items-center md:gap-8 md:px-8 md:py-10"
        >
            <component
                :is="icon"
                class="h-12 w-12 shrink-0 text-kraft-ink"
                :stroke-width="1.5"
                aria-hidden="true"
            />
            <div class="flex-1">
                <h3 class="sign text-3xl md:text-4xl">{{ title }}</h3>
                <p
                    class="mt-2 max-w-prose text-base leading-relaxed text-kraft-ink md:text-lg"
                >
                    {{ body }}
                </p>
            </div>
            <Link
                v-if="actionHref && actionLabel"
                :href="actionHref"
                class="sign inline-flex h-12 shrink-0 items-center gap-2 border-board border-ink bg-sun px-5 text-xl text-ink transition-colors duration-feedback ease-market hover:bg-sun-deep"
            >
                {{ actionLabel }}
                <ArrowRight class="h-5 w-5" aria-hidden="true" />
            </Link>
        </div>
    </div>
</template>
