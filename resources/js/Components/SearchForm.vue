<script setup lang="ts">
import { useBusy } from '@/composables/useBusy';
import { router, usePage } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ref, useId } from 'vue';
import BusyLabel from './BusyLabel.vue';

/* Storefront search. A plain GET form, so it also works before JS loads. */
withDefaults(
    defineProps<{
        size?: 'md' | 'lg';
        placeholder?: string;
        onTarp?: boolean;
    }>(),
    {
        size: 'md',
        onTarp: false,
        placeholder: 'Search coffee, stoneware, bayong…',
    },
);

// Keep the current search in the box on the results page (SSR-safe: reads the page URL).
const current = new URLSearchParams(usePage().url.split('?')[1] ?? '').get('q');
const q = ref(current ?? '');
const id = useId();

const { busy, track } = useBusy();

const submit = () => {
    if (busy.value) return;
    router.get(
        route('products.index'),
        q.value.trim() ? { q: q.value.trim() } : {},
        track,
    );
};
</script>

<template>
    <form
        role="search"
        :action="route('products.index')"
        method="get"
        class="flex w-full"
        @submit.prevent="submit"
    >
        <label :for="id" class="sr-only"
            >Search {{ $page.props.appName }}</label
        >
        <div
            class="flex min-w-0 flex-1 items-center gap-2 rounded-l-full border border-control bg-surface px-4 text-ink focus-within:z-10 focus-within:border-brand focus-within:outline-none focus-within:ring-0"
            :class="[
                size === 'lg' ? 'h-14' : 'h-11',
                onTarp
                    ? 'focus-within:ring-2 focus-within:ring-white'
                    : 'focus-within:ring-2 focus-within:ring-brand focus-within:ring-offset-2',
            ]"
        >
            <Search class="h-5 w-5 shrink-0 text-muted" aria-hidden="true" />
            <input
                :id="id"
                v-model="q"
                name="q"
                type="search"
                autocomplete="off"
                enterkeyhint="search"
                :placeholder="placeholder"
                class="h-full min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-ink placeholder:text-muted focus:outline-none focus:ring-0"
            />
        </div>
        <button
            type="submit"
            :disabled="busy"
            :aria-busy="busy || undefined"
            class="heading -ml-px shrink-0 rounded-r-full bg-brand px-6 text-white transition-colors hover:bg-brand-deep disabled:cursor-wait"
            :class="size === 'lg' ? 'h-14 text-xl' : 'h-11 text-lg'"
        >
            <BusyLabel
                :busy="busy"
                loading-label="Finding…"
                status="Searching…"
                replace
            >
                Find
            </BusyLabel>
        </button>
    </form>
</template>
