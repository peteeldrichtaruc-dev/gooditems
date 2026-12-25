<script setup lang="ts">
import { computed } from 'vue';

/*
 * Small pill for a status or fact ("Sold out", "Pending", "Admin").
 * Colour never carries the meaning alone: the text always says it.
 *
 * - neutral: white with a hairline (default; facts and drafts)
 * - ink: ink fill (blocking states: sold out, suspended, rejected)
 * - brand: soft green (approved, published, live)
 * - warning: soft amber (needs attention: pending review, low stock)
 * - soft: grey tile (waiting on someone else; a status, not a button)
 */
const props = withDefaults(
    defineProps<{
        tone?: 'neutral' | 'ink' | 'brand' | 'warning' | 'soft';
    }>(),
    { tone: 'neutral' },
);

const classes = computed(() => [
    'inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-semibold leading-none',
    {
        neutral: 'border-line-strong bg-surface text-ink',
        ink: 'border-ink bg-ink text-white',
        brand: 'border-transparent bg-brand-soft text-brand',
        warning: 'border-transparent bg-warning-soft text-warning',
        soft: 'border-transparent bg-tile text-ink',
    }[props.tone],
]);
</script>

<template>
    <span :class="classes"><slot /></span>
</template>
