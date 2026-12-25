<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import type { Component } from 'vue';

/*
 * Nothing here yet: a soft tile with a plain message and one action.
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
    <div class="rounded-xl bg-tile">
        <div
            class="flex flex-col items-start gap-4 px-5 pb-8 pt-6 md:flex-row md:items-center md:gap-8 md:px-8 md:py-10"
        >
            <component
                :is="icon"
                class="h-12 w-12 shrink-0 text-muted"
                :stroke-width="1.5"
                aria-hidden="true"
            />
            <div class="flex-1">
                <h3 class="heading text-xl md:text-2xl">{{ title }}</h3>
                <p
                    class="mt-2 max-w-prose text-base leading-relaxed text-muted md:text-lg"
                >
                    {{ body }}
                </p>
            </div>
            <Link
                v-if="actionHref && actionLabel"
                :href="actionHref"
                class="inline-flex h-11 shrink-0 items-center gap-2 rounded-full bg-brand px-5 font-semibold text-white transition-colors duration-feedback ease-ui hover:bg-brand-deep"
            >
                {{ actionLabel }}
                <ArrowRight class="h-5 w-5" aria-hidden="true" />
            </Link>
        </div>
    </div>
</template>
