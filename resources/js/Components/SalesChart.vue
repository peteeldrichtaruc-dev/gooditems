<script setup lang="ts">
import type { SalesBar } from '@/types/admin';
import { computed, ref } from 'vue';

/*
 * Sales per day (or week) as one series of columns. No library: columns are
 * flex children sized in percent of a rounded maximum, with three recessive
 * gridlines. Hover shows the day's figures; the same numbers are in the table
 * view under the chart, so nothing depends on the pointer. DESIGN.md › Charts.
 */
const props = defineProps<{ bars: SalesBar[]; unit: 'day' | 'week' }>();

const peso = (cents: number) =>
    new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2,
    }).format(cents / 100);

const compact = (cents: number) =>
    '₱' +
    new Intl.NumberFormat('en-PH', {
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(cents / 100);

// A "nice" top: 1, 2 or 5 times a power of ten, at or above the largest bar.
const top = computed(() => {
    const max = Math.max(0, ...props.bars.map((b) => b.sales_cents));
    if (max === 0) return 100000;
    const p = 10 ** Math.floor(Math.log10(max));
    return ([1, 2, 5, 10].find((m) => m * p >= max) ?? 10) * p;
});

const height = (cents: number) => `${(cents / top.value) * 100}%`;
const empty = computed(() => props.bars.every((b) => b.sales_cents === 0));

// x labels: first, middle and last bucket.
const ticks = computed(() => {
    const n = props.bars.length;
    return n ? [0, Math.floor((n - 1) / 2), n - 1] : [];
});

const hovered = ref<number | null>(null);
const active = computed(() =>
    hovered.value === null ? null : props.bars[hovered.value],
);
// The readout sits beside the hovered column, opening away from the nearer edge.
const readoutStyle = computed(() => {
    const i = hovered.value ?? 0;
    const n = props.bars.length;
    return i < n / 2
        ? { left: `${(i / n) * 100}%` }
        : { right: `${((n - 1 - i) / n) * 100}%` };
});

// For screen readers, before the table: the total and the best bucket.
const best = computed(() =>
    props.bars.reduce<SalesBar | null>(
        (b, x) => (x.sales_cents > (b?.sales_cents ?? 0) ? x : b),
        null,
    ),
);
const total = computed(() =>
    props.bars.reduce((sum, b) => sum + b.sales_cents, 0),
);
</script>

<template>
    <figure class="space-y-3">
        <div class="flex gap-3">
            <!-- y axis -->
            <div
                class="tnum flex h-48 w-14 shrink-0 flex-col justify-between text-right text-xs text-board-muted"
                aria-hidden="true"
            >
                <span class="-translate-y-1/2">{{ compact(top) }}</span>
                <span>{{ compact(top / 2) }}</span>
                <span class="translate-y-1/2">₱0</span>
            </div>

            <div class="relative min-w-0 flex-1">
                <!-- gridlines -->
                <div
                    class="pointer-events-none absolute inset-0 flex h-48 flex-col justify-between"
                    aria-hidden="true"
                >
                    <span class="border-t border-board-line" />
                    <span class="border-t border-board-line" />
                    <span class="border-t border-ink" />
                </div>

                <!-- columns -->
                <div
                    class="relative flex h-48 items-end gap-0.5"
                    aria-hidden="true"
                    @mouseleave="hovered = null"
                >
                    <div
                        v-for="(bar, i) in bars"
                        :key="bar.date"
                        class="flex h-full min-w-0 flex-1 items-end justify-center"
                        @mouseenter="hovered = i"
                    >
                        <span
                            class="block w-full max-w-6 bg-chart transition-opacity duration-feedback"
                            :class="
                                hovered !== null && hovered !== i
                                    ? 'opacity-50'
                                    : ''
                            "
                            :style="{ height: height(bar.sales_cents) }"
                        />
                    </div>
                </div>

                <!-- x labels -->
                <div
                    class="relative mt-2 h-4 text-xs text-board-muted"
                    aria-hidden="true"
                >
                    <span
                        v-for="(t, k) in ticks"
                        :key="t"
                        class="absolute whitespace-nowrap"
                        :class="[
                            k === 0 ? 'left-0' : '',
                            k === 1 ? 'left-1/2 -translate-x-1/2' : '',
                            k === 2 ? 'right-0' : '',
                        ]"
                        >{{ bars[t].short }}</span
                    >
                </div>

                <!-- hover readout -->
                <p
                    v-if="active"
                    class="pointer-events-none absolute top-0 whitespace-nowrap border border-ink bg-board px-3 py-2 text-sm"
                    :style="readoutStyle"
                    aria-hidden="true"
                >
                    <span class="tnum block font-semibold">{{
                        peso(active.sales_cents)
                    }}</span>
                    <span class="block text-board-muted"
                        >{{ active.label }} ·
                        {{ active.orders }}
                        {{ active.orders === 1 ? 'order' : 'orders' }}</span
                    >
                </p>
                <p
                    v-if="empty"
                    class="absolute inset-x-0 top-16 text-center text-board-muted"
                >
                    No sales in this period.
                </p>
            </div>
        </div>

        <p class="sr-only">
            {{ peso(total) }} in sales over {{ bars.length }}
            {{ unit === 'week' ? 'weeks' : 'days' }}.<template v-if="best">
                Highest: {{ best.label }},
                {{ peso(best.sales_cents) }}.</template
            >
            The table below has every {{ unit }}.
        </p>
        <details class="text-sm">
            <summary class="cursor-pointer font-semibold">
                Show as a table
            </summary>
            <div class="mt-2 max-h-72 overflow-y-auto border border-board-line">
                <table class="w-full text-left">
                    <caption class="sr-only">
                        Sales per
                        {{
                            unit
                        }}
                    </caption>
                    <thead>
                        <tr class="border-b border-board-line">
                            <th scope="col" class="px-3 py-2">
                                {{ unit === 'week' ? 'Week' : 'Day' }}
                            </th>
                            <th scope="col" class="px-3 py-2 text-right">
                                Orders
                            </th>
                            <th scope="col" class="px-3 py-2 text-right">
                                Sales
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="bar in bars"
                            :key="bar.date"
                            class="border-b border-board-line last:border-0"
                        >
                            <th scope="row" class="px-3 py-1.5 font-normal">
                                {{ bar.label }}
                            </th>
                            <td class="tnum px-3 py-1.5 text-right">
                                {{ bar.orders }}
                            </td>
                            <td class="tnum px-3 py-1.5 text-right">
                                {{ peso(bar.sales_cents) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </figure>
</template>
