<script setup lang="ts">
import { CircleCheck, Info } from 'lucide-vue-next';

/*
 * A status line inside a board: something happened ("We sent the link") or
 * something to know ("Your email isn't confirmed yet"). Not for errors: those
 * belong to their field (Field) or a toast. Tarp left rule, ink text.
 */
withDefaults(defineProps<{ tone?: 'success' | 'info' }>(), {
    tone: 'success',
});
</script>

<template>
    <div
        :role="tone === 'success' ? 'status' : undefined"
        class="flex items-start gap-3 border-l-4 border-tarp bg-tarp-soft px-4 py-3 text-ink"
    >
        <CircleCheck
            v-if="tone === 'success'"
            class="mt-0.5 h-5 w-5 shrink-0 text-tarp"
            aria-hidden="true"
        />
        <Info
            v-else
            class="mt-0.5 h-5 w-5 shrink-0 text-tarp"
            aria-hidden="true"
        />
        <div class="flex-1 leading-snug"><slot /></div>
    </div>
</template>
