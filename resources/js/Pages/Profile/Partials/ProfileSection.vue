<script setup lang="ts">
/*
 * One profile section: sign heading and a line of context on kraft, the form
 * on a board. Side by side from md, stacked on phones.
 */
defineProps<{
    title: string;
    description: string;
    headingId: string;
}>();
</script>

<template>
    <section
        :aria-labelledby="headingId"
        class="grid gap-4 md:grid-cols-3 md:gap-8"
    >
        <div>
            <h2 :id="headingId" class="sign text-3xl">{{ title }}</h2>
            <p class="mt-2 max-w-prose leading-relaxed text-kraft-ink">
                {{ description }}
            </p>
        </div>
        <div class="board p-5 sm:p-6 md:col-span-2 lg:max-w-xl">
            <slot />
        </div>
    </section>
</template>
