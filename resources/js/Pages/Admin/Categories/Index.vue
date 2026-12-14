<script setup lang="ts">
import BusyLabel from '@/Components/BusyLabel.vue';
import Button from '@/Components/Button.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { AdminCategory, AdminCategoryWithChildren } from '@/types/admin';
import type { CategoryIcon } from '@/types/storefront';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Plus, Tags } from 'lucide-vue-next';
import { ref } from 'vue';

/*
 * The category tree, one level deep: top-level categories (the storefront's
 * aisles, in this order) with their subcategories under them. Order with the
 * up/down buttons; they work by keyboard, no dragging needed.
 */
defineProps<{ categories: AdminCategoryWithChildren[] }>();

// One move at a time: every reorder button waits while one is saving, and
// the one pressed shows the spinner (after the loading delay).
const moving = ref<string | null>(null);

function move(category: AdminCategory, direction: 'up' | 'down') {
    if (moving.value) return;
    router.post(
        route('admin.categories.move', category.id),
        { direction },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (moving.value = `${category.id}-${direction}`),
            onFinish: () => (moving.value = null),
        },
    );
}
</script>

<template>
    <Head title="Categories · Admin" />

    <DashboardLayout area="admin" title="Categories">
        <template #actions>
            <Button size="sm" :href="route('admin.categories.create')">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Add a category
            </Button>
        </template>

        <div class="max-w-4xl space-y-4">
            <p class="max-w-prose text-board-muted">
                Top-level categories are the aisles shoppers see in the
                storefront, in this order. Subcategories sit under one of them.
            </p>

            <ol
                v-if="categories.length"
                class="space-y-3"
                aria-label="Categories"
            >
                <li
                    v-for="(category, index) in categories"
                    :key="category.id"
                    class="border border-board-line"
                >
                    <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <component
                            :is="
                                categoryIcon(
                                    category.icon as CategoryIcon | null,
                                )
                            "
                            class="h-5 w-5 shrink-0"
                            aria-hidden="true"
                        />
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="
                                    route('admin.categories.edit', category.id)
                                "
                                class="font-semibold underline underline-offset-4 hover:no-underline"
                                >{{ category.name }}</Link
                            >
                            <p class="text-sm text-board-muted">
                                /{{ category.slug }}
                                <template v-if="category.blurb">
                                    · {{ category.blurb }}</template
                                >
                            </p>
                        </div>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                class="flex h-11 w-11 items-center justify-center hover:bg-board-line disabled:cursor-not-allowed disabled:text-board-line disabled:hover:bg-transparent"
                                :disabled="index === 0 || moving !== null"
                                :aria-busy="
                                    moving === `${category.id}-up` || undefined
                                "
                                @click="move(category, 'up')"
                            >
                                <BusyLabel
                                    :busy="moving === `${category.id}-up`"
                                    status="Moving…"
                                    replace
                                    ><ArrowUp
                                        class="h-5 w-5"
                                        aria-hidden="true"
                                /></BusyLabel>
                                <span class="sr-only"
                                    >Move {{ category.name }} up</span
                                >
                            </button>
                            <button
                                type="button"
                                class="flex h-11 w-11 items-center justify-center hover:bg-board-line disabled:cursor-not-allowed disabled:text-board-line disabled:hover:bg-transparent"
                                :disabled="
                                    index === categories.length - 1 ||
                                    moving !== null
                                "
                                :aria-busy="
                                    moving === `${category.id}-down` ||
                                    undefined
                                "
                                @click="move(category, 'down')"
                            >
                                <BusyLabel
                                    :busy="moving === `${category.id}-down`"
                                    status="Moving…"
                                    replace
                                    ><ArrowDown
                                        class="h-5 w-5"
                                        aria-hidden="true"
                                /></BusyLabel>
                                <span class="sr-only"
                                    >Move {{ category.name }} down</span
                                >
                            </button>
                        </div>
                    </div>

                    <ol
                        v-if="category.children.length"
                        class="divide-y divide-board-line border-t border-board-line"
                        :aria-label="`Subcategories of ${category.name}`"
                    >
                        <li
                            v-for="(child, childIndex) in category.children"
                            :key="child.id"
                            class="flex items-center gap-3 py-2 pl-12 pr-4"
                        >
                            <div class="min-w-0 flex-1">
                                <Link
                                    :href="
                                        route('admin.categories.edit', child.id)
                                    "
                                    class="underline underline-offset-4 hover:no-underline"
                                    >{{ child.name }}</Link
                                >
                                <span
                                    class="ml-2 hidden text-sm text-board-muted sm:inline"
                                    >/{{ child.slug }}</span
                                >
                            </div>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="flex h-11 w-11 items-center justify-center hover:bg-board-line disabled:cursor-not-allowed disabled:text-board-line disabled:hover:bg-transparent"
                                    :disabled="
                                        childIndex === 0 || moving !== null
                                    "
                                    :aria-busy="
                                        moving === `${child.id}-up` || undefined
                                    "
                                    @click="move(child, 'up')"
                                >
                                    <BusyLabel
                                        :busy="moving === `${child.id}-up`"
                                        status="Moving…"
                                        replace
                                        ><ArrowUp
                                            class="h-5 w-5"
                                            aria-hidden="true"
                                    /></BusyLabel>
                                    <span class="sr-only"
                                        >Move {{ child.name }} up</span
                                    >
                                </button>
                                <button
                                    type="button"
                                    class="flex h-11 w-11 items-center justify-center hover:bg-board-line disabled:cursor-not-allowed disabled:text-board-line disabled:hover:bg-transparent"
                                    :disabled="
                                        childIndex ===
                                            category.children.length - 1 ||
                                        moving !== null
                                    "
                                    :aria-busy="
                                        moving === `${child.id}-down` ||
                                        undefined
                                    "
                                    @click="move(child, 'down')"
                                >
                                    <BusyLabel
                                        :busy="moving === `${child.id}-down`"
                                        status="Moving…"
                                        replace
                                        ><ArrowDown
                                            class="h-5 w-5"
                                            aria-hidden="true"
                                    /></BusyLabel>
                                    <span class="sr-only"
                                        >Move {{ child.name }} down</span
                                    >
                                </button>
                            </div>
                        </li>
                    </ol>

                    <div class="border-t border-board-line py-1 pl-12 pr-4">
                        <Link
                            :href="
                                route('admin.categories.create', {
                                    parent: category.id,
                                })
                            "
                            class="inline-flex h-11 items-center gap-2 text-sm font-semibold underline-offset-4 hover:underline"
                        >
                            <Plus class="h-4 w-4" aria-hidden="true" />
                            Add a subcategory to {{ category.name }}
                        </Link>
                    </div>
                </li>
            </ol>

            <div
                v-else
                class="flex items-start gap-4 border border-board-line px-5 py-6"
            >
                <Tags
                    class="mt-0.5 h-6 w-6 shrink-0 text-board-muted"
                    stroke-width="1.75"
                    aria-hidden="true"
                />
                <div class="space-y-1">
                    <p class="font-semibold">No categories yet</p>
                    <p class="max-w-prose text-board-muted">
                        Add the first aisle. Sellers pick a category for every
                        product, and shoppers browse by them.
                    </p>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
