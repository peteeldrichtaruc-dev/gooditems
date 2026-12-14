<script setup lang="ts" generic="T">
import { computed, useId } from 'vue';

/*
 * Dense table for dashboards (product register). Columns are declared once;
 * a cell renders `row[key]` unless the page gives a `#cell-{key}` slot.
 *
 * - The caption names the table for screen readers (visually hidden unless
 *   `showCaption`).
 * - Wide tables scroll sideways inside a focusable region, so keyboard users
 *   can scroll it too. Columns marked `phoneHidden` drop out below 640px. The region is `relative` so visually
 *   hidden (sr-only) text inside cells stays inside it on narrow screens.
 * - `loading` shows skeleton rows in place (no spinner over content).
 * - No rows: the `#empty` slot, or `emptyText`, in a single full-width cell.
 */
export interface Column {
    key: string;
    label: string;
    align?: 'left' | 'right';
    /** Hide the visible header text (the label still reaches screen readers). */
    srOnlyLabel?: boolean;
    /**
     * Leave the column out below 640px. Only for columns whose content the
     * row already repeats on phones (e.g. a line under the name), so the
     * table fits without scrolling sideways.
     */
    phoneHidden?: boolean;
}

const props = withDefaults(
    defineProps<{
        caption: string;
        columns: Column[];
        rows: T[];
        rowKey: (row: T) => string | number;
        loading?: boolean;
        emptyText?: string;
        showCaption?: boolean;
    }>(),
    {
        loading: false,
        emptyText: 'Nothing here yet.',
        showCaption: false,
    },
);

const captionId = `table-${useId()}`;
const skeletonRows = computed(() => Array.from({ length: 4 }, (_, i) => i));

function cell(row: T, key: string): unknown {
    return (row as Record<string, unknown>)[key];
}
</script>

<template>
    <div
        role="region"
        :aria-labelledby="captionId"
        tabindex="0"
        class="relative overflow-x-auto border border-board-line"
    >
        <table class="w-full border-collapse text-left">
            <caption
                :id="captionId"
                :class="
                    showCaption
                        ? 'px-4 py-3 text-left font-semibold'
                        : 'sr-only'
                "
            >
                {{
                    caption
                }}
            </caption>
            <thead class="bg-board-line/60">
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        scope="col"
                        class="whitespace-nowrap px-4 py-2.5 text-sm font-semibold text-ink"
                        :class="[
                            column.align === 'right' ? 'text-right' : '',
                            { 'hidden sm:table-cell': column.phoneHidden },
                        ]"
                    >
                        <span :class="column.srOnlyLabel ? 'sr-only' : ''">{{
                            column.label
                        }}</span>
                    </th>
                </tr>
            </thead>
            <tbody v-if="loading" aria-busy="true">
                <tr
                    v-for="i in skeletonRows"
                    :key="i"
                    class="border-t border-board-line"
                >
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        class="px-4 py-3"
                        :class="{ 'hidden sm:table-cell': column.phoneHidden }"
                    >
                        <span
                            class="block h-4 w-3/4 bg-board-line motion-safe:animate-pulse"
                        />
                    </td>
                </tr>
            </tbody>
            <tbody v-else-if="rows.length">
                <tr
                    v-for="row in rows"
                    :key="props.rowKey(row)"
                    class="border-t border-board-line hover:bg-board-line/30"
                >
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        class="px-4 py-3 align-top"
                        :class="[
                            column.align === 'right' ? 'tnum text-right' : '',
                            { 'hidden sm:table-cell': column.phoneHidden },
                        ]"
                    >
                        <slot
                            :name="`cell-${column.key}`"
                            :row="row"
                            :value="cell(row, column.key)"
                        >
                            {{ cell(row, column.key) }}
                        </slot>
                    </td>
                </tr>
            </tbody>
            <tbody v-else>
                <tr class="border-t border-board-line">
                    <td
                        :colspan="columns.length"
                        class="px-4 py-10 text-center text-board-muted"
                    >
                        <slot name="empty">{{ emptyText }}</slot>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
