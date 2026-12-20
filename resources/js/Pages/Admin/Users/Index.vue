<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import TextInput from '@/Components/TextInput.vue';
import { useBusy } from '@/composables/useBusy';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { manilaDate } from '@/types/admin';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ref } from 'vue';

/*
 * Every account, newest first (admins only). Open one to change its role or
 * suspend it.
 */
type Tab = 'all' | 'staff' | 'sellers' | 'suspended';

interface Row {
    id: number;
    name: string;
    email: string;
    role: 'user' | 'moderator' | 'admin';
    role_label: string;
    store: { name: string; status_label: string } | null;
    suspended: boolean;
    joined_at: string;
}

const props = defineProps<{
    users: Paginated<Row>;
    filters: { q: string; tab: Tab };
    counts: Record<Tab, number>;
}>();

const tabs: { key: Tab; label: string }[] = [
    { key: 'all', label: 'Everyone' },
    { key: 'staff', label: 'Staff' },
    { key: 'sellers', label: 'Sellers' },
    { key: 'suspended', label: 'Suspended' },
];

const columns: Column[] = [
    { key: 'name', label: 'Account' },
    { key: 'role', label: 'Role', phoneHidden: true },
    { key: 'store', label: 'Store', phoneHidden: true },
    { key: 'joined', label: 'Joined', align: 'right', phoneHidden: true },
];

const q = ref(props.filters.q);
const { busy: searching, track } = useBusy();

function search() {
    if (searching.value) return;
    router.get(
        route('admin.users.index'),
        {
            q: q.value || undefined,
            tab: props.filters.tab === 'all' ? undefined : props.filters.tab,
        },
        { preserveState: true, preserveScroll: true, ...track },
    );
}
</script>

<template>
    <Head title="Users · Admin" />

    <DashboardLayout area="admin" title="Users">
        <div class="max-w-5xl space-y-6">
            <p class="max-w-prose text-board-muted">
                Every account, newest first. Open one to change its role or
                suspend it.
            </p>

            <nav aria-label="Filter accounts" class="min-w-0 max-w-full">
                <ul class="tab-row scroll-cue">
                    <li v-for="t in tabs" :key="t.key" class="shrink-0">
                        <Link
                            :href="
                                route('admin.users.index', {
                                    tab: t.key === 'all' ? undefined : t.key,
                                    q: filters.q || undefined,
                                })
                            "
                            class="flex h-11 items-center gap-2 border-b-2 px-3 font-semibold"
                            :class="
                                filters.tab === t.key
                                    ? 'border-ink text-ink'
                                    : 'border-transparent text-board-muted hover:text-ink'
                            "
                            :aria-current="
                                filters.tab === t.key ? 'page' : undefined
                            "
                        >
                            {{ t.label }}
                            <span class="tnum text-sm font-normal"
                                >({{ counts[t.key] }})</span
                            >
                        </Link>
                    </li>
                </ul>
            </nav>

            <form
                role="search"
                class="flex flex-wrap items-end gap-3"
                @submit.prevent="search"
            >
                <div class="w-full max-w-sm">
                    <label
                        for="admin-user-search"
                        class="mb-1.5 block font-semibold"
                        >Name or email</label
                    >
                    <TextInput
                        id="admin-user-search"
                        v-model="q"
                        type="search"
                        autocomplete="off"
                    />
                </div>
                <Button
                    type="submit"
                    variant="secondary"
                    :loading="searching"
                    loading-label="Searching…"
                >
                    <Search class="h-4 w-4" aria-hidden="true" />
                    Search
                </Button>
            </form>

            <DataTable
                caption="Accounts"
                :columns="columns"
                :rows="users.data"
                :row-key="(row) => row.id"
            >
                <template #cell-name="{ row }">
                    <span class="block min-w-0">
                        <Link
                            :href="route('admin.users.show', row.id)"
                            class="text-link font-semibold"
                            >{{ row.name }}</Link
                        >
                        <Badge v-if="row.suspended" tone="ink" class="ml-2"
                            >Suspended</Badge
                        >
                        <span
                            class="block break-all text-sm text-board-muted"
                            >{{ row.email }}</span
                        >
                        <span class="block text-sm text-board-muted sm:hidden"
                            >{{ row.role_label
                            }}<template v-if="row.store">
                                · {{ row.store.name }}</template
                            >
                            · joined {{ manilaDate(row.joined_at) }}</span
                        >
                    </span>
                </template>
                <template #cell-role="{ row }">
                    <Badge :tone="row.role === 'user' ? 'neutral' : 'tarp'">{{
                        row.role_label
                    }}</Badge>
                </template>
                <template #cell-store="{ row }">
                    <template v-if="row.store">
                        {{ row.store.name }}
                        <span class="block text-sm text-board-muted">{{
                            row.store.status_label
                        }}</span>
                    </template>
                    <span v-else class="text-board-muted">—</span>
                </template>
                <template #cell-joined="{ row }">
                    <span class="tnum whitespace-nowrap">{{
                        manilaDate(row.joined_at)
                    }}</span>
                </template>
                <template #empty>
                    <template v-if="filters.q">
                        No accounts match “{{ filters.q }}”.
                        <Link
                            :href="route('admin.users.index')"
                            class="text-link ml-1"
                            >Show everyone</Link
                        >
                    </template>
                    <template v-else-if="filters.tab === 'suspended'"
                        >No suspended accounts.</template
                    >
                    <template v-else>No accounts here.</template>
                </template>
            </DataTable>

            <Pagination :page="users" noun="accounts" />
        </div>
    </DashboardLayout>
</template>
