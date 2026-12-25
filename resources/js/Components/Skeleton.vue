<script setup lang="ts">
import { useDelayedFlag } from '@/composables/useDelayedFlag';

/*
 * A placeholder shape for content that loads after the page (DESIGN.md ›
 * Loading & feedback). Purely visual: aria-hidden; the region it sits in
 * carries aria-busy and a status. The shape is there from the start so
 * nothing moves when the content lands; the gentle pulse starts only if
 * the wait passes the loading delay, and never with reduced motion.
 *
 * variant: block (fills its box; give it a size or aspect), text (one line
 * of the surrounding type: put it inside an element with the real content's
 * font classes, so it's exactly as tall as that line), line (a fixed h-4
 * bar), circle.
 * tone: card, page or dark (in a card's header strip).
 */
withDefaults(
    defineProps<{
        variant?: 'block' | 'text' | 'line' | 'circle';
        tone?: 'card' | 'page' | 'dark';
    }>(),
    { variant: 'block', tone: 'card' },
);

const pulsing = useDelayedFlag(() => true);
</script>

<template>
    <span
        aria-hidden="true"
        class="block"
        :class="[
            {
                card: 'bg-tile',
                page: 'bg-line',
                dark: 'bg-line',
            }[tone],
            {
                block: '',
                text: 'max-w-full',
                line: 'h-4 max-w-full',
                circle: 'aspect-square rounded-full',
            }[variant],
            { 'motion-safe:animate-pulse': pulsing },
        ]"
    >
        <template v-if="variant === 'text'">&nbsp;</template>
    </span>
</template>
