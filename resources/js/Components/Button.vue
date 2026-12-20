<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BusyLabel from './BusyLabel.vue';
import { useRegister } from './register';

/*
 * The one button. `href` renders an Inertia link styled as a button.
 *
 * - primary: sun fill, "press this" (one per region, The One Yellow Rule)
 * - secondary: board fill
 * - danger: ink fill, for destructive actions; the label names the action
 *   ("Delete account"). Never red: red means money (DESIGN.md).
 *
 * Busy (DESIGN.md › Loading & feedback): bind `loading` to the request
 * (form.processing). The button disables at once; the spinner and optional
 * `loadingLabel` ("Saving…") appear only if the wait passes 200ms, and the
 * button keeps its width. A link with `method` tracks its own request.
 *
 * A busy button never shows its own label beside the spinner. Give it a
 * `loadingLabel` that names the action ("Save" → "Saving…"); without one it
 * says "Processing…".
 *
 * Storefront buttons are painted signs (condensed uppercase); in dashboards
 * (product register) they are Barlow 600, sentence case.
 */
const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'danger';
        size?: 'md' | 'sm';
        type?: 'button' | 'submit' | 'reset';
        href?: string;
        method?: 'get' | 'post' | 'put' | 'patch' | 'delete';
        loading?: boolean;
        loadingLabel?: string;
        disabled?: boolean;
        block?: boolean;
    }>(),
    {
        variant: 'primary',
        size: 'md',
        type: 'button',
        href: undefined,
        method: undefined,
        // Undefined means "never busy": no room is reserved for a spinner.
        loading: undefined,
        loadingLabel: undefined,
        disabled: false,
        block: false,
    },
);

const register = useRegister();
// A link with a method (post, put, delete) is busy while its request runs.
const sending = ref(false);
const busy = computed(() => !!props.loading || sending.value);
const loadable = computed(() => props.loading !== undefined || !!props.method);
const inactive = computed(() => props.disabled || busy.value);
const linkEvents = {
    onStart: () => (sending.value = true),
    onFinish: () => (sending.value = false),
};

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2 border-2 border-ink transition-colors duration-feedback ease-market',
    register === 'brand'
        ? [
              'sign',
              props.size === 'md' ? 'h-12 px-5 text-xl' : 'h-11 px-4 text-lg',
          ]
        : [
              'font-semibold',
              props.size === 'md' ? 'h-11 px-4' : 'h-9 px-3 text-sm',
          ],
    // Disabled reads "can't use this"; busy keeps the variant's colours (it's
    // working, not unavailable) and drops only the hover.
    props.disabled
        ? 'cursor-not-allowed border-board-muted bg-board-line text-board-muted'
        : [
              {
                  primary: 'bg-sun text-ink',
                  secondary: 'bg-board text-ink',
                  danger: 'bg-ink text-board',
              }[props.variant],
              busy.value
                  ? ''
                  : {
                        primary: 'hover:bg-sun-deep',
                        secondary: 'hover:bg-board-line',
                        danger: 'hover:border-tarp-deep hover:bg-tarp-deep',
                    }[props.variant],
          ],
    props.block ? 'w-full' : '',
    busy.value ? 'cursor-wait' : '',
]);
</script>

<template>
    <Link
        v-if="href && !disabled"
        :href="href"
        :method="method"
        :as="method && method !== 'get' ? 'button' : 'a'"
        :disabled="busy || undefined"
        :aria-busy="busy || undefined"
        :class="[classes, { 'pointer-events-none': busy }]"
        v-bind="method && method !== 'get' ? linkEvents : {}"
    >
        <BusyLabel
            v-if="loadable"
            :busy="busy"
            :loading-label="loadingLabel ?? 'Processing…'"
        >
            <slot />
        </BusyLabel>
        <slot v-else />
    </Link>
    <button
        v-else
        :type="type"
        :disabled="inactive"
        :aria-busy="busy || undefined"
        :class="classes"
    >
        <BusyLabel
            v-if="loadable"
            :busy="busy"
            :loading-label="loadingLabel ?? 'Processing…'"
        >
            <slot />
        </BusyLabel>
        <slot v-else />
    </button>
</template>
