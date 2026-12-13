<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import { useRegister } from './register';

/*
 * The one button. `href` renders an Inertia link styled as a button.
 *
 * - primary: sun fill, "press this" (one per region, The One Yellow Rule)
 * - secondary: board fill
 * - danger: ink fill, for destructive actions; the label names the action
 *   ("Delete account"). Never red: red means money (DESIGN.md).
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
        disabled?: boolean;
        block?: boolean;
    }>(),
    {
        variant: 'primary',
        size: 'md',
        type: 'button',
        href: undefined,
        method: undefined,
        loading: false,
        disabled: false,
        block: false,
    },
);

const register = useRegister();
const inactive = computed(() => props.disabled || props.loading);

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2 border-board border-ink transition-colors duration-feedback ease-market',
    'disabled:cursor-not-allowed disabled:border-board-muted disabled:bg-board-line disabled:text-board-muted',
    register === 'brand'
        ? [
              'sign',
              props.size === 'md' ? 'h-12 px-5 text-xl' : 'h-11 px-4 text-lg',
          ]
        : [
              'font-semibold',
              props.size === 'md' ? 'h-11 px-4' : 'h-9 px-3 text-sm',
          ],
    {
        primary: 'bg-sun text-ink hover:bg-sun-deep',
        secondary: 'bg-board text-ink hover:bg-board-line',
        danger: 'bg-ink text-board hover:bg-tarp-deep hover:border-tarp-deep',
    }[props.variant],
    props.block ? 'w-full' : '',
    props.loading ? 'cursor-wait' : '',
]);
</script>

<template>
    <Link
        v-if="href && !inactive"
        :href="href"
        :method="method"
        :as="method && method !== 'get' ? 'button' : 'a'"
        :class="classes"
    >
        <slot />
    </Link>
    <button
        v-else
        :type="type"
        :disabled="inactive"
        :aria-busy="loading || undefined"
        :class="classes"
    >
        <LoaderCircle
            v-if="loading"
            class="h-5 w-5 shrink-0 motion-safe:animate-spin"
            aria-hidden="true"
        />
        <slot />
    </button>
</template>
