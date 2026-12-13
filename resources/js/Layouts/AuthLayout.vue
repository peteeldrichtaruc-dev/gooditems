<script setup lang="ts">
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { Head } from '@inertiajs/vue3';

/*
 * Sign-in, sign-up and password pages: the full storefront shell (so people
 * never feel they left the market), a painted-sign heading on kraft, and the
 * form on one board. Links to the neighbouring page go under the board.
 */
defineProps<{
    title: string;
    intro?: string;
}>();
</script>

<template>
    <StorefrontLayout :aisle-nav="false">
        <Head :title="title" />

        <div class="mx-auto max-w-md px-4 pb-4 pt-8 md:pt-12">
            <h1 class="sign text-4xl md:text-5xl">{{ title }}</h1>
            <p
                v-if="intro || $slots.intro"
                class="mt-3 max-w-prose text-pretty text-lg leading-relaxed text-kraft-ink"
            >
                <slot name="intro">{{ intro }}</slot>
            </p>

            <div class="board mt-6 p-5 sm:p-6">
                <slot />
            </div>

            <div v-if="$slots.after" class="mt-5 space-y-2 text-kraft-ink">
                <slot name="after" />
            </div>
        </div>
    </StorefrontLayout>
</template>
