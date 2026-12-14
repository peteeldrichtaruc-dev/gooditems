<script setup lang="ts">
import { announce } from '@/announcer';
import { useDelayedFlag } from '@/composables/useDelayedFlag';
import { LoaderCircle } from 'lucide-vue-next';
import { watch } from 'vue';

/*
 * A control's label that can turn busy without changing the control's size:
 * the idle label and the busy content (spinner + loadingLabel, or spinner +
 * the same label) share one grid cell, so the control is always as wide as
 * the wider of the two. The busy content shows only after the loading delay
 * (useDelayedFlag); screen readers keep the idle label as the control's name
 * and hear the status through the shared announcer.
 * `loadingLabel`: visible busy text ("Saving…"); also what's announced.
 * `status`: announced only, for controls that show just a spinner.
 * `replace`: the busy content is the spinner alone (icon-only and short
 *   controls), so the control keeps its idle size exactly.
 */
const props = withDefaults(
    defineProps<{
        busy: boolean;
        loadingLabel?: string;
        status?: string;
        replace?: boolean;
    }>(),
    { loadingLabel: undefined, status: undefined, replace: false },
);

const shown = useDelayedFlag(() => props.busy);

watch(shown, (visible) => {
    if (visible) {
        announce(props.status ?? props.loadingLabel ?? 'Working on it…');
    }
});
</script>

<template>
    <span class="inline-grid place-items-center">
        <span
            class="col-start-1 row-start-1 inline-flex items-center gap-2"
            :class="{ 'opacity-0': shown }"
        >
            <slot />
        </span>
        <span
            class="col-start-1 row-start-1 inline-flex items-center gap-2"
            :class="{ invisible: !shown }"
            aria-hidden="true"
        >
            <LoaderCircle
                class="h-5 w-5 shrink-0 motion-safe:animate-spin"
                data-busy-spinner
            />
            <template v-if="!replace">
                <template v-if="loadingLabel">{{ loadingLabel }}</template>
                <slot v-else />
            </template>
        </span>
    </span>
</template>
