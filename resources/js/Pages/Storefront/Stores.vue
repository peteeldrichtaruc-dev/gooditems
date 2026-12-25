<script setup lang="ts">
import Button from '@/Components/Button.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Field from '@/Components/Field.vue';
import PageMeta from '@/Components/PageMeta.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import StoreStall from '@/Components/StoreStall.vue';
import TextInput from '@/Components/TextInput.vue';
import { useBusy } from '@/composables/useBusy';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { StallsPageProps } from '@/types/storefront';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, SearchX, Store } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';

/*
 * The Stalls page: every open stall, newest first. A name search and an aisle
 * filter live in the URL, so results can be shared and the back button works.
 */
const props = defineProps<StallsPageProps>();
const page = usePage();

const form = reactive({ ...props.filters });
watch(
    () => props.filters,
    (f) => Object.assign(form, f),
);

const aisles = computed(() =>
    page.props.navCategories.map((c) => ({ value: c.slug, label: c.name })),
);

const filtered = computed(() => !!(props.filters.q || props.filters.category));

const { busy, track } = useBusy();

function apply() {
    if (busy.value) return;
    router.get(
        route('stores.index'),
        {
            q: form.q.trim() || undefined,
            category: form.category || undefined,
        },
        { preserveScroll: true, preserveState: true, ...track },
    );
}

const countLabel = computed(() => {
    const n = props.stores.total;
    const stalls = `${n} ${n === 1 ? 'stall' : 'stalls'}`;
    if (!filtered.value) return stalls;
    const parts = [
        props.filters.q ? `named like “${props.filters.q}”` : '',
        props.category ? `selling ${props.category.name}` : '',
    ].filter(Boolean);
    return `${stalls} ${parts.join(', ')}`;
});
</script>

<template>
    <PageMeta
        :title="filtered ? `Stalls: ${countLabel}` : 'Stalls'"
        :meta="meta"
    />

    <StorefrontLayout>
        <div class="mx-auto max-w-page px-4 pt-6 md:px-6 md:pt-10">
            <header>
                <h1 class="heading text-balance text-3xl text-ink md:text-5xl">
                    Stalls
                </h1>
                <p class="mt-2 max-w-prose text-pretty text-muted">
                    Independent stores from around the Philippines. Our team
                    checks each one before it opens, and every stall packs and
                    ships its own orders.
                </p>
            </header>

            <form
                v-if="hasStalls"
                role="search"
                aria-label="Find a stall"
                class="card mt-6 grid gap-4 p-4 sm:p-5 md:grid-cols-[minmax(0,1fr)_16rem_auto] md:items-end"
                @submit.prevent="apply"
            >
                <Field label="Stall name" v-slot="{ control }">
                    <TextInput
                        v-model="form.q"
                        v-bind="control"
                        type="search"
                        maxlength="100"
                        placeholder="Search stall name or craft..."
                        autocomplete="off"
                    />
                </Field>
                <Field label="Sells in aisle" v-slot="{ control }">
                    <SelectInput
                        v-model="form.category"
                        v-bind="control"
                        :options="[
                            { value: '', label: 'Every aisle' },
                            ...aisles,
                        ]"
                    />
                </Field>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <Button
                        type="submit"
                        variant="primary"
                        :loading="busy"
                        loading-label="Showing…"
                        >Show stalls</Button
                    >
                    <Link
                        v-if="filtered"
                        :href="route('stores.index')"
                        class="font-semibold text-brand underline underline-offset-4"
                        >Clear</Link
                    >
                </div>
            </form>

            <p
                v-if="hasStalls"
                class="mt-5 font-semibold text-ink"
                aria-live="polite"
            >
                {{ countLabel }}
            </p>

            <h2 class="sr-only">Stalls</h2>
            <ul
                v-if="stores.data.length"
                class="mt-4 grid gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-3"
            >
                <li
                    v-for="store in stores.data"
                    :key="store.slug"
                    class="lift flex"
                >
                    <StoreStall
                        class="w-full"
                        :href="route('stores.show', store.slug)"
                        :name="store.name"
                        :stall="store.stall"
                        :town="store.town"
                        :sells="store.tagline"
                        :logo-url="store.logo_url"
                        :products-count="store.products_count"
                        :rating="store.rating"
                        :cod="store.cod"
                    />
                </li>
                <!-- Fills the last row on the final page so no stall sits alone. -->
                <li
                    v-if="
                        stores.next_page_url === null &&
                        stores.data.length % 3 !== 0
                    "
                    class="flex"
                    :class="
                        stores.data.length % 3 === 1
                            ? 'sm:col-span-2 lg:col-span-2'
                            : ''
                    "
                >
                    <div
                        class="card flex w-full flex-col justify-between gap-4 p-5 md:p-6"
                    >
                        <div class="flex flex-col gap-2">
                            <h3 class="heading text-xl text-ink">
                                Want a stall here?
                            </h3>
                            <p class="text-base leading-snug text-muted">
                                Our team reviews every application before your
                                stall opens.
                            </p>
                        </div>
                        <Link
                            :href="route('sell')"
                            class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-5 font-semibold text-white transition-colors hover:bg-brand-deep"
                        >
                            Apply to sell
                            <ArrowRight class="h-5 w-5" aria-hidden="true" />
                        </Link>
                    </div>
                </li>
            </ul>
            <EmptyState
                v-else-if="hasStalls"
                class="mt-4"
                :icon="SearchX"
                title="No stalls match"
                :body="`Nothing ${countLabel.replace(/^0 stalls /, '')}. Try another name or aisle.`"
                :action-href="route('stores.index')"
                action-label="See every stall"
            />
            <EmptyState
                v-else
                class="mt-6"
                :icon="Store"
                title="The first stalls are setting up"
                :body="`Our team checks every store before it opens. Make yours one of the first at ${$page.props.appName}.`"
                :action-href="route('sell')"
                :action-label="`Sell on ${$page.props.appName}`"
            />

            <Pagination class="mt-8" :page="stores" noun="stalls" />
        </div>
    </StorefrontLayout>
</template>
