<script setup lang="ts">
import type { Paginated } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Page links for a Laravel paginator. Always says where you are
 * ("21–40 of 134"). Below sm only Previous/Next show; from sm the numbered
 * pages show too. Renders nothing when everything fits on one page.
 */
const props = withDefaults(
    defineProps<{
        page: Omit<Paginated<unknown>, 'data'>;
        /** What is being counted, plural ("stores", "orders"). */
        noun?: string;
        preserveScroll?: boolean;
    }>(),
    { noun: 'results', preserveScroll: false },
);

// Laravel's first and last links are Previous/Next; the rest are pages or "...".
const pages = computed(() => props.page.links.slice(1, -1));

const step =
    'flex h-11 min-w-11 items-center justify-center gap-1 border px-3 font-semibold transition-colors duration-feedback ease-ui rounded-full';
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        aria-label="Pagination"
        class="flex flex-wrap items-center justify-between gap-3"
    >
        <p class="tnum text-muted">
            <template v-if="page.from && page.to">
                <span class="font-semibold text-ink"
                    >{{ page.from }}–{{ page.to }}</span
                >
                of {{ page.total }} {{ noun }}
            </template>
            <template v-else>
                Page
                <span class="font-semibold text-ink">{{
                    page.current_page
                }}</span>
                of {{ page.last_page }}
            </template>
        </p>

        <ul class="flex items-center gap-1">
            <li>
                <Link
                    v-if="page.prev_page_url"
                    :href="page.prev_page_url"
                    :preserve-scroll="preserveScroll"
                    :class="[
                        step,
                        'border-line-strong bg-surface hover:bg-tile',
                    ]"
                    rel="prev"
                >
                    <ChevronLeft class="h-5 w-5" aria-hidden="true" />
                    <span>Previous</span>
                </Link>
                <span
                    v-else
                    :class="[step, 'border-line text-muted']"
                    aria-disabled="true"
                >
                    <ChevronLeft class="h-5 w-5" aria-hidden="true" />
                    <span>Previous</span>
                </span>
            </li>
            <li
                v-for="(link, index) in pages"
                :key="index"
                class="hidden sm:block"
            >
                <span
                    v-if="!link.url"
                    :class="[step, 'border-transparent text-muted']"
                    >…</span
                >
                <Link
                    v-else
                    :href="link.url"
                    :preserve-scroll="preserveScroll"
                    :class="[
                        step,
                        'tnum',
                        link.active
                            ? 'border-brand bg-brand text-white'
                            : 'border-transparent hover:bg-tile',
                    ]"
                    :aria-current="link.active ? 'page' : undefined"
                >
                    <span class="sr-only">Page </span>{{ link.label }}
                </Link>
            </li>
            <li>
                <Link
                    v-if="page.next_page_url"
                    :href="page.next_page_url"
                    :preserve-scroll="preserveScroll"
                    :class="[
                        step,
                        'border-line-strong bg-surface hover:bg-tile',
                    ]"
                    rel="next"
                >
                    <span>Next</span>
                    <ChevronRight class="h-5 w-5" aria-hidden="true" />
                </Link>
                <span
                    v-else
                    :class="[step, 'border-line text-muted']"
                    aria-disabled="true"
                >
                    <span>Next</span>
                    <ChevronRight class="h-5 w-5" aria-hidden="true" />
                </span>
            </li>
        </ul>
    </nav>
</template>
