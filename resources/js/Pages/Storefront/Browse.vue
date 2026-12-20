<script setup lang="ts">
import Button from '@/Components/Button.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import Checkbox from '@/Components/Checkbox.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageMeta from '@/Components/PageMeta.vue';
import Pagination from '@/Components/Pagination.vue';
import ProductBoard from '@/Components/ProductBoard.vue';
import { useBusy } from '@/composables/useBusy';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { BrowseFilters, BrowsePageProps } from '@/types/storefront';
import { Link, router } from '@inertiajs/vue3';
import { ChevronRight, SearchX, SlidersHorizontal, X } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';

/*
 * Browsing the market: all products (also the search results page) or one
 * aisle/subcategory. Filters live in the URL, so results can be shared and
 * the back button works. On phones the filters fold behind one button.
 */
const props = defineProps<BrowsePageProps>();

const tones = ['kraft', 'tarp', 'sun', 'price'] as const;

const form = reactive({
    min: props.filters.min ?? '',
    max: props.filters.max ?? '',
    in_stock: props.filters.in_stock,
    sort: props.filters.sort,
    stalls: [...props.filters.stalls],
});
watch(
    () => props.filters,
    (f) =>
        Object.assign(form, {
            min: f.min ?? '',
            max: f.max ?? '',
            in_stock: f.in_stock,
            sort: f.sort,
            stalls: [...f.stalls],
        }),
);

const here = computed(() =>
    props.category
        ? route('categories.show', props.category.slug)
        : route('products.index'),
);

/** Only what differs from the defaults goes in the URL. */
function query(overrides: Partial<BrowseFilters> = {}) {
    const f = { ...props.filters, ...form, ...overrides };
    return {
        q: f.q || undefined,
        min: f.min || undefined,
        max: f.max || undefined,
        in_stock: f.in_stock ? 1 : undefined,
        sort: f.sort !== 'newest' ? f.sort : undefined,
        stall: f.stalls.length ? f.stalls : undefined,
    };
}

const { busy: applying, track } = useBusy();

/** Puts the filters in the URL. The sort, stock and stall controls call it as they change; the price form calls submit(). */
function apply(overrides: Partial<BrowseFilters> = {}) {
    router.get(here.value, query(overrides), {
        preserveScroll: true,
        preserveState: true,
        ...track,
    });
}

function submit() {
    apply();
    showFilters.value = false;
}

function onSort(sort: BrowseFilters['sort']) {
    form.sort = sort;
    apply({ sort });
}

function onInStock(in_stock: boolean) {
    form.in_stock = in_stock;
    apply({ in_stock });
}

function onStall(slug: string, on: boolean) {
    form.stalls = on
        ? [...form.stalls.filter((s) => s !== slug), slug]
        : form.stalls.filter((s) => s !== slug);
    apply({ stalls: form.stalls });
}

const filtered = computed(
    () =>
        !!(
            props.filters.min ||
            props.filters.max ||
            props.filters.in_stock ||
            props.filters.stalls.length
        ),
);
const clearUrl = computed(() =>
    props.category
        ? route('categories.show', {
              slug: props.category.slug,
              q: props.filters.q || undefined,
              sort:
                  props.filters.sort !== 'newest'
                      ? props.filters.sort
                      : undefined,
          })
        : route('products.index', {
              q: props.filters.q || undefined,
              sort:
                  props.filters.sort !== 'newest'
                      ? props.filters.sort
                      : undefined,
          }),
);

const showFilters = ref(false);

const title = computed(() => {
    if (props.filters.q) return `Results for “${props.filters.q}”`;
    return props.category?.name ?? 'All products';
});

const countLabel = computed(() => {
    const n = props.products.total;
    return `${n.toLocaleString('en-PH')} ${n === 1 ? 'product' : 'products'}`;
});

const empty = computed(() => {
    if (props.filters.q)
        return {
            title: 'Nothing on these boards',
            body: `No products match “${props.filters.q}”${filtered.value ? ' with these filters' : ''}. Try fewer words, another spelling, or a wider price range.`,
        };
    if (filtered.value)
        return {
            title: 'Nothing at that price',
            body: 'No products match these filters. Try a wider price range, or include sold-out items.',
        };
    return {
        title: 'Stocking the stalls',
        body: `Nothing in ${props.category?.name ?? 'the market'} yet. Sellers are setting out their first products, so check back soon.`,
    };
});

const sorts = [
    { value: 'newest', label: 'Newest' },
    { value: 'popular', label: 'Popular' },
    { value: 'price_asc', label: 'Price: low to high' },
    { value: 'price_desc', label: 'Price: high to low' },
] as const;
</script>

<template>
    <PageMeta
        :title="
            filters.q
                ? `Search: ${filters.q}`
                : (category?.name ?? 'All products')
        "
        :meta="meta"
    />

    <StorefrontLayout>
        <div class="mx-auto max-w-market px-4 pt-4 md:px-6 md:pt-8">
            <nav v-if="category" aria-label="Breadcrumb">
                <ol
                    class="flex flex-wrap items-center gap-1 text-sm text-kraft-ink"
                >
                    <li>
                        <Link
                            :href="route('home')"
                            class="underline-offset-4 hover:underline"
                            >Home</Link
                        >
                    </li>
                    <li v-if="category.parent" class="flex items-center gap-1">
                        <ChevronRight class="h-4 w-4" aria-hidden="true" />
                        <Link
                            :href="
                                route('categories.show', category.parent.slug)
                            "
                            class="underline-offset-4 hover:underline"
                            >{{ category.parent.name }}</Link
                        >
                    </li>
                    <li class="flex items-center gap-1">
                        <ChevronRight class="h-4 w-4" aria-hidden="true" />
                        <span aria-current="page" class="font-semibold">{{
                            category.name
                        }}</span>
                    </li>
                </ol>
            </nav>

            <header class="mt-3">
                <h1 class="sign text-balance text-4xl md:text-6xl">
                    {{ title }}
                </h1>
                <p v-if="filters.q && category" class="mt-1 text-kraft-ink">
                    in {{ category.name }}
                </p>
                <p v-else-if="category?.blurb" class="mt-1 text-kraft-ink">
                    {{ category.blurb }}
                </p>
                <p class="mt-2 font-semibold" aria-live="polite">
                    {{ countLabel }}
                </p>
            </header>

            <!-- Narrow an aisle to one of its subcategories. -->
            <nav
                v-if="aisle && aisle.children.length"
                aria-label="Subcategories"
                class="-mx-4 mt-5 overflow-x-auto px-4 md:mx-0 md:px-0"
            >
                <ul class="flex gap-2 pb-1">
                    <li class="shrink-0">
                        <Link
                            :href="
                                route('categories.show', {
                                    slug: aisle.slug,
                                    ...query(),
                                })
                            "
                            class="inline-flex h-11 items-center border-2 border-ink px-3 font-semibold"
                            :class="
                                category?.slug === aisle.slug
                                    ? 'bg-ink text-board'
                                    : 'bg-board hover:bg-sun/40'
                            "
                            :aria-current="
                                category?.slug === aisle.slug
                                    ? 'page'
                                    : undefined
                            "
                            >All {{ aisle.name.toLowerCase() }}</Link
                        >
                    </li>
                    <li
                        v-for="child in aisle.children"
                        :key="child.slug"
                        class="shrink-0"
                    >
                        <Link
                            :href="
                                route('categories.show', {
                                    slug: child.slug,
                                    ...query(),
                                })
                            "
                            class="inline-flex h-11 items-center border-2 border-ink px-3 font-semibold"
                            :class="
                                category?.slug === child.slug
                                    ? 'bg-ink text-board'
                                    : 'bg-board hover:bg-sun/40'
                            "
                            :aria-current="
                                category?.slug === child.slug
                                    ? 'page'
                                    : undefined
                            "
                            >{{ child.name }}</Link
                        >
                    </li>
                </ul>
            </nav>

            <div
                class="mt-6 lg:grid lg:grid-cols-[16rem_minmax(0,1fr)] lg:items-start lg:gap-8"
            >
                <!-- Filters: a board in the sidebar from 1024px; folded behind a button on phones. Sticky from 1024px so sort and filter stay in reach. -->
                <div class="lg:sticky lg:top-4 lg:self-start">
                    <button
                        type="button"
                        class="mb-4 inline-flex h-11 items-center gap-2 border-2 border-ink bg-board px-4 font-semibold lg:hidden"
                        :aria-expanded="showFilters"
                        aria-controls="browse-filters"
                        @click="showFilters = !showFilters"
                    >
                        <SlidersHorizontal class="h-5 w-5" aria-hidden="true" />
                        Filter and sort
                        <span
                            v-if="filtered"
                            class="bg-ink px-1.5 text-sm text-board"
                            >On</span
                        >
                    </button>

                    <form
                        id="browse-filters"
                        role="search"
                        aria-label="Filter and sort products"
                        class="board mb-6 space-y-5 p-4 lg:mb-0 lg:block"
                        :class="showFilters ? 'block' : 'hidden'"
                        @submit.prevent="submit"
                    >
                        <div>
                            <label
                                for="browse-sort"
                                class="mb-1.5 block font-semibold"
                                >Sort by</label
                            >
                            <select
                                id="browse-sort"
                                :value="form.sort"
                                @change="
                                    onSort(
                                        ($event.target as HTMLSelectElement)
                                            .value as BrowseFilters['sort'],
                                    )
                                "
                                class="h-11 w-full border-2 border-ink bg-board px-3 focus:border-ink focus:ring-0"
                            >
                                <option
                                    v-for="s in sorts"
                                    :key="s.value"
                                    :value="s.value"
                                >
                                    {{ s.label }}
                                </option>
                            </select>
                        </div>

                        <fieldset>
                            <legend class="mb-1.5 font-semibold">
                                Price, in pesos
                            </legend>
                            <div class="flex items-center gap-2">
                                <label for="browse-min" class="sr-only"
                                    >Lowest price</label
                                >
                                <input
                                    id="browse-min"
                                    v-model="form.min"
                                    inputmode="decimal"
                                    placeholder="Min"
                                    class="tnum h-11 w-full min-w-0 border-2 border-ink bg-board px-3 focus:border-ink focus:ring-0"
                                />
                                <span aria-hidden="true">–</span>
                                <label for="browse-max" class="sr-only"
                                    >Highest price</label
                                >
                                <input
                                    id="browse-max"
                                    v-model="form.max"
                                    inputmode="decimal"
                                    placeholder="Max"
                                    class="tnum h-11 w-full min-w-0 border-2 border-ink bg-board px-3 focus:border-ink focus:ring-0"
                                />
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="mb-1.5 font-semibold">Stall</legend>
                            <ul
                                v-if="stalls.length"
                                class="max-h-56 space-y-1 overflow-y-auto"
                            >
                                <li v-for="stall in stalls" :key="stall.slug">
                                    <label
                                        class="flex min-h-11 cursor-pointer items-center gap-3"
                                    >
                                        <input
                                            :checked="
                                                form.stalls.includes(stall.slug)
                                            "
                                            @change="
                                                onStall(
                                                    stall.slug,
                                                    (
                                                        $event.target as HTMLInputElement
                                                    ).checked,
                                                )
                                            "
                                            type="checkbox"
                                            :value="stall.slug"
                                            class="checkbox"
                                        />
                                        <span class="min-w-0 flex-1">{{
                                            stall.name
                                        }}</span>
                                        <span class="tnum text-kraft-ink">{{
                                            stall.count
                                        }}</span>
                                    </label>
                                </li>
                            </ul>
                            <p v-else class="text-kraft-ink">
                                No stalls have products here yet.
                            </p>
                        </fieldset>

                        <Checkbox
                            :checked="form.in_stock"
                            @update:checked="onInStock"
                            >In stock only</Checkbox
                        >

                        <div class="flex flex-wrap items-center gap-3">
                            <Button type="submit" size="sm" :loading="applying"
                                >Show results</Button
                            >
                            <Link
                                v-if="filtered"
                                :href="clearUrl"
                                class="text-link inline-flex items-center gap-1"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                                Clear filters
                            </Link>
                        </div>
                    </form>
                </div>

                <div>
                    <h2 class="sr-only">Products</h2>
                    <ul
                        v-if="products.data.length"
                        class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4"
                    >
                        <li
                            v-for="(product, i) in products.data"
                            :key="product.slug"
                            class="lift flex"
                        >
                            <ProductBoard
                                class="w-full"
                                :href="route('products.show', product.slug)"
                                :name="product.name"
                                :price-cents="product.price_cents"
                                :stock="product.stock"
                                :store-name="product.store.name"
                                :stall="product.store.stall"
                                :image-src="product.image_url"
                                :image-srcset="product.image_srcset"
                                :rating="product.rating"
                                :icon="categoryIcon(product.category_icon)"
                                :tone="tones[i % tones.length]"
                            />
                        </li>
                    </ul>
                    <EmptyState
                        v-else
                        :icon="SearchX"
                        :title="empty.title"
                        :body="empty.body"
                        :action-href="filtered ? clearUrl : route('home')"
                        :action-label="
                            filtered ? 'Clear filters' : 'Back to the market'
                        "
                    />

                    <Pagination class="mt-8" :page="products" noun="products" />
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
