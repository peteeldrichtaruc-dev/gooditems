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
            class="flex min-w-0 flex-1 items-center gap-2 border-2 border-r-0 border-ink bg-board px-3 text-ink focus-within:outline focus-within:outline-focus focus-within:outline-offset-2"
            :class="[
                size === 'lg' ? 'h-14' : 'h-11',
                onTarp
                    ? 'focus-within:outline-sun'
                    : 'focus-within:outline-ink',
            ]"
        >
            <Search
                class="h-5 w-5 shrink-0 text-board-muted"
                aria-hidden="true"
            />
            <input
                :id="id"
                v-model="q"
                name="q"
                type="search"
                autocomplete="off"
                enterkeyhint="search"
                :placeholder="placeholder"
                class="h-full min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-ink placeholder:text-board-muted focus:outline-none focus:ring-0 focus-visible:outline-none"
            />
        </div>
        <button
            type="submit"
            :disabled="busy"
            :aria-busy="busy || undefined"
            class="sign shrink-0 border-2 border-ink bg-sun px-5 text-ink transition-colors hover:bg-sun-deep disabled:cursor-wait"
            :class="size === 'lg' ? 'h-14 text-2xl' : 'h-11 text-xl'"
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
