<script setup lang="ts">
import Field from '@/Components/Field.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { manilaDate } from '@/types/admin';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

/*
 * The moderation log: every staff decision, newest first, with who made it
 * and the reason. Read-only. Money decisions only reach admins (the server
 * leaves them out for moderators, tab included).
 */
type Group = 'stores' | 'products' | 'reviews' | 'problems' | 'money';

interface Entry {
    id: number;
    action: string;
    action_label: string;
    group: Group;
    actor: string;
    reason: string | null;
    at: string;
    subject: { label: string; detail: string | null; href: string | null };
}

const props = defineProps<{
    logs: Paginated<Entry>;
    filters: { type: Group | null; staff: number | null };
    types: { key: Group; label: string }[];
    staff: { id: number; name: string }[];
}>();

const tabs = [{ key: null, label: 'Everything' }, ...props.types];

const staffOptions = [
    { value: 0, label: 'Everyone' },
    ...props.staff.map((s) => ({ value: s.id, label: s.name })),
];
// 0 means everyone; changing it reloads the list straight away.
const staffModel = ref<number>(props.filters.staff ?? 0);
watch(staffModel, (id) =>
    router.get(
        route('admin.log'),
        { type: props.filters.type ?? undefined, staff: id || undefined },
        { preserveScroll: true, preserveState: true },
    ),
);
</script>

<template>
    <Head title="Moderation log · Admin" />

    <DashboardLayout area="admin" title="Moderation log">
        <div class="max-w-4xl space-y-6">
            <p class="max-w-prose text-board-muted">
                Every staff decision, newest first, with who made it and why.
                Nothing here can be changed.
            </p>

            <div
                class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3"
            >
                <nav aria-label="Filter the log" class="min-w-0 max-w-full">
                    <ul class="tab-row scroll-cue">
                        <li
                            v-for="t in tabs"
                            :key="t.key ?? 'all'"
                            class="shrink-0"
                        >
                            <Link
                                :href="
                                    route('admin.log', {
                                        type: t.key ?? undefined,
                                        staff: filters.staff ?? undefined,
                                    })
                                "
                                class="flex h-11 items-center border-b-2 px-3 font-semibold"
                                :class="
                                    filters.type === t.key
                                        ? 'border-ink text-ink'
                                        : 'border-transparent text-board-muted hover:text-ink'
                                "
                                :aria-current="
                                    filters.type === t.key ? 'page' : undefined
                                "
                                >{{ t.label }}</Link
                            >
                        </li>
                    </ul>
                </nav>

                <Field
                    label="Staff member"
                    class="w-full sm:w-56"
                    v-slot="{ control }"
                >
                    <SelectInput
                        v-model="staffModel"
                        v-bind="control"
                        :options="staffOptions"
                    />
                </Field>
            </div>

            <ol
                v-if="logs.data.length"
                class="divide-y divide-board-line border-y border-board-line"
            >
                <li
                    v-for="entry in logs.data"
                    :key="entry.id"
                    class="grid gap-1 py-4 sm:grid-cols-[10rem_1fr] sm:gap-6"
                >
                    <p class="tnum text-sm text-board-muted">
                        <time :datetime="entry.at">{{
                            manilaDate(entry.at, true)
                        }}</time>
                    </p>
                    <div class="min-w-0 space-y-1">
                        <p>
                            <span class="font-semibold">{{ entry.actor }}</span>
                            {{ entry.action_label.charAt(0).toLowerCase()
                            }}{{ entry.action_label.slice(1) }}:
                            <Link
                                v-if="entry.subject.href"
                                :href="entry.subject.href"
                                class="text-link font-semibold"
                                >{{ entry.subject.label }}</Link
                            >
                            <span v-else class="font-semibold">{{
                                entry.subject.label
                            }}</span>
                            <span
                                v-if="entry.subject.detail"
                                class="text-board-muted"
                            >
                                · {{ entry.subject.detail }}</span
                            >
                        </p>
                        <p
                            v-if="entry.reason"
                            class="max-w-prose whitespace-pre-line break-words text-board-muted"
                        >
                            {{ entry.reason }}
                        </p>
                    </div>
                </li>
            </ol>

            <p v-else class="text-board-muted">
                <template v-if="filters.type || filters.staff">
                    Nothing matches these filters.
                    <Link :href="route('admin.log')" class="text-link ml-1"
                        >Show everything</Link
                    >
                </template>
                <template v-else>
                    No decisions yet. Approving a store, hiding a review or
                    unpublishing a product shows up here.
                </template>
            </p>

            <Pagination :page="logs" noun="entries" />
        </div>
    </DashboardLayout>
</template>
