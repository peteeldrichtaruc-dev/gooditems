<script setup lang="ts">
import { ImageOff } from 'lucide-vue-next';
import { ref, type Component } from 'vue';

/*
 * Product image with a designed fallback. Always square, so the grid never
 * shifts while images load. With no src (or a failed load) it shows a soft grey
 * tile with the category icon and keeps the alt text as its accessible name.
 */
withDefaults(
    defineProps<{
        src?: string | null;
        /** WebP copies ("url 400w, …"); the browser picks one for `sizes`. */
        srcset?: string | null;
        sizes?: string;
        alt: string;
        icon?: Component;
        eager?: boolean;
        // Visible mark on the fallback, e.g. "No photo yet".
        label?: string;
    }>(),
    {
        src: null,
        srcset: null,
        sizes: undefined,
        icon: undefined,
        eager: false,
        label: undefined,
    },
);

const failed = ref(false);
</script>

<template>
    <div class="relative aspect-square w-full overflow-hidden">
        <img
            v-if="src && !failed"
            :src="src"
            :srcset="srcset ?? undefined"
            :sizes="srcset ? sizes : undefined"
            :alt="alt"
            width="600"
            height="600"
            :loading="eager ? 'eager' : 'lazy'"
            decoding="async"
            class="h-full w-full object-cover"
            @error="failed = true"
        />
        <div
            v-else
            role="img"
            :aria-label="alt"
            class="flex h-full w-full flex-col items-center justify-center gap-3 bg-tile text-muted"
        >
            <component
                :is="icon ?? ImageOff"
                class="h-1/5 w-1/5"
                :stroke-width="1.5"
                aria-hidden="true"
            />
            <span
                v-if="label"
                class="rounded-full border border-line-strong bg-surface px-2.5 py-0.5 text-xs font-semibold text-muted"
                aria-hidden="true"
            >
                {{ label }}
            </span>
        </div>
    </div>
</template>
