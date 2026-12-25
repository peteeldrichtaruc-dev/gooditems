<script setup lang="ts">
import { announcement } from '@/announcer';
import { dismissToast, pauseToast, scheduleToast, toasts } from '@/toasts';
import { CircleAlert, CircleCheck, Info, X } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

/*
 * Renders the toast store (resources/js/toasts.ts), fed by `toast` flash data.
 * Success and info toasts are polite (role=status) and leave after 6 seconds, paused
 * while hovered or focused. Errors are assertive (role=alert) and stay until
 * dismissed. Both live regions are always in the DOM so screen readers hear
 * new messages. Mounted once in each layout.
 *
 * Toasts render only once mounted: a page that lands with a flash toast has
 * it in the store before hydration, but the server rendered an empty list,
 * so showing it in the first client render would be a hydration mismatch.
 */
const regions = [
    { key: 'error', types: ['error'], role: 'alert', live: 'assertive' },
    {
        key: 'status',
        types: ['success', 'info'],
        role: 'status',
        live: 'polite',
    },
] as const;

const mounted = ref(false);
onMounted(() => (mounted.value = true));
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col gap-2 sm:inset-x-auto sm:right-6 sm:w-96"
    >
        <TransitionGroup
            v-for="region in regions"
            :key="region.key"
            tag="ul"
            :role="region.role"
            :aria-live="region.live"
            class="flex flex-col gap-2"
            enter-active-class="transition duration-state ease-ui"
            enter-from-class="opacity-0 motion-safe:translate-y-2"
            leave-active-class="transition-opacity duration-feedback ease-ui"
            leave-to-class="opacity-0"
        >
            <li
                v-for="toast in mounted
                    ? toasts.filter((t) =>
                          (region.types as readonly string[]).includes(t.type),
                      )
                    : []"
                :key="toast.id"
                class="pointer-events-auto flex items-start gap-3 rounded-xl border border-line-strong bg-surface py-3 pl-4 pr-2 text-ink shadow-lift"
                @mouseenter="pauseToast(toast)"
                @mouseleave="scheduleToast(toast)"
                @focusin="pauseToast(toast)"
                @focusout="scheduleToast(toast)"
            >
                <CircleAlert
                    v-if="toast.type === 'error'"
                    class="mt-0.5 h-5 w-5 shrink-0 text-danger"
                    aria-hidden="true"
                />
                <Info
                    v-else-if="toast.type === 'info'"
                    class="mt-0.5 h-5 w-5 shrink-0 text-brand"
                    aria-hidden="true"
                />
                <CircleCheck
                    v-else
                    class="mt-0.5 h-5 w-5 shrink-0 text-brand"
                    aria-hidden="true"
                />
                <p class="flex-1 pt-px font-semibold leading-snug">
                    {{ toast.message }}
                </p>
                <button
                    type="button"
                    class="-my-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-full hover:bg-tile"
                    @click="dismissToast(toast.id)"
                >
                    <X class="h-5 w-5" aria-hidden="true" />
                    <span class="sr-only">Dismiss</span>
                </button>
            </li>
        </TransitionGroup>
    </div>
    <!-- Status messages that aren't toasts ("Saving…"), see announcer.ts. -->
    <p class="sr-only" role="status" aria-live="polite" aria-atomic="true">
        {{ announcement }}
    </p>
</template>
