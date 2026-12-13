<script setup lang="ts">
import { computed } from 'vue';
import { useRegister } from './register';

/*
 * Small square tag for a status or fact ("Sold out", "Pending", "Admin").
 * Colour never carries the meaning alone: the text always says it.
 *
 * - neutral: board fill, 1px ink border (default; facts and drafts)
 * - ink: ink fill (blocking states: sold out, suspended, rejected)
 * - tarp: tarp-soft fill (approved, published, live)
 * - sun: sun fill (needs attention: pending review)
 */
const props = withDefaults(
    defineProps<{ tone?: 'neutral' | 'ink' | 'tarp' | 'sun' }>(),
    { tone: 'neutral' },
);

const register = useRegister();

const classes = computed(() => [
    'inline-flex items-center gap-1 border px-1.5 py-0.5 leading-none',
    register === 'brand'
        ? 'font-sign text-sm font-semibold uppercase tracking-label'
        : 'text-sm font-semibold',
    {
        neutral: 'border-ink bg-board text-ink',
        ink: 'border-ink bg-ink text-board',
        tarp: 'border-tarp-soft bg-tarp-soft text-tarp-deep',
        sun: 'border-sun bg-sun text-ink',
    }[props.tone],
]);
</script>

<template>
    <span :class="classes"><slot /></span>
</template>
