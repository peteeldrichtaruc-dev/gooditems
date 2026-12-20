<script setup lang="ts">
/*
 * The demo site notice (DEMO_MODE): a slim board-coloured strip above every
 * layout's header. A safety notice, so it can't be dismissed. Rendered from
 * the page props in the server HTML, so nothing moves when the page loads.
 */
defineProps<{ text: string | null }>();
</script>

<template>
    <div
        v-if="text"
        role="note"
        aria-label="Demo site notice"
        class="border-b border-ink bg-board px-4 py-1.5 text-ink"
    >
        <p
            class="mx-auto max-w-market text-pretty text-center text-sm leading-snug"
        >
            {{ text }}
        </p>
    </div>
</template>
