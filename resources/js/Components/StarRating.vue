<script setup lang="ts">
import { Star } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Read-only stars: whole for a shopper's own rating, partly filled for an
 * average (4.6 fills 92% of the row). Sun fill, ink outline. One image to
 * screen readers: "Rated 4.6 out of 5".
 */
const props = withDefaults(
    defineProps<{ value: number; size?: 'sm' | 'md' }>(),
    { size: 'sm' },
);

const fill = computed(
    () => `${(Math.min(5, Math.max(0, props.value)) / 5) * 100}%`,
);
const icon = computed(() => (props.size === 'md' ? 'h-5 w-5' : 'h-4 w-4'));
const label = computed(
    () =>
        `Rated ${Number.isInteger(props.value) ? props.value : props.value.toFixed(1)} out of 5`,
);
</script>

<template>
    <span
        role="img"
        :aria-label="label"
        class="relative inline-flex shrink-0 align-middle"
    >
        <span class="flex gap-px" aria-hidden="true">
            <Star
                v-for="n in 5"
                :key="n"
                :class="icon"
                class="text-ink"
                :stroke-width="2"
            />
        </span>
        <span
            class="absolute inset-y-0 left-0 flex gap-px overflow-hidden"
            :style="{ width: fill }"
            aria-hidden="true"
        >
            <Star
                v-for="n in 5"
                :key="n"
                :class="icon"
                class="shrink-0 fill-rating text-ink"
                :stroke-width="2"
            />
        </span>
    </span>
</template>
