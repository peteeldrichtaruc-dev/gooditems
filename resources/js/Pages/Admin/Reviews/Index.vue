<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import StarRating from '@/Components/StarRating.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { useBusy } from '@/composables/useBusy';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { manilaDate } from '@/types/admin';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { EyeOff, Search } from 'lucide-vue-next';
import { ref } from 'vue';

/*
 * Every review, newest first. "1–2 stars" is where problems show up first;
 * hiding needs a reason the author reads, and takes the review out of the
 * product's rating.
 */
type Tab = 'all' | 'low' | 'hidden';

interface Row {
    id: number;
    product: string;
    product_url: string | null;
    store: string;
    rating: number;
    body: string | null;
    author: string;
    created_at: string;
    reply: string | null;
    hidden: { reason: string; by: string; at: string } | null;
    can_hide: boolean;
}

const props = defineProps<{
    filters: { q: string; tab: Tab };
    counts: Record<Tab, number>;
    reviews: Paginated<Row>;
}>();

const tabs: { key: Tab; label: string }[] = [
    { key: 'all', label: 'Showing' },
    { key: 'low', label: '1–2 stars' },
    { key: 'hidden', label: 'Hidden' },
];

const q = ref(props.filters.q);
const { busy: searching, track } = useBusy();

function search() {
    if (searching.value) return;
    router.get(
        route('admin.reviews.index'),
        {
            q: q.value || undefined,
            tab: props.filters.tab === 'all' ? undefined : props.filters.tab,
        },
        { preserveState: true, preserveScroll: true, ...track },
    );
}

const target = ref<Row | null>(null);
const form = useForm({ reason: '' });

function openHide(row: Row) {
    form.reset();
    form.clearErrors();
    target.value = row;
}

function close() {
    target.value = null;
}

function hide() {
    if (form.processing || !target.value) return; // no double submits
    form.post(route('admin.reviews.hide', target.value.id), {
        preserveScroll: true,
        onSuccess: close,
        onError: () =>
            requestAnimationFrame(() =>
                document
                    .querySelector<HTMLElement>(
                        '[role="dialog"] [aria-invalid="true"], dialog [aria-invalid="true"]',
                    )
                    ?.focus(),
            ),
    });
}
</script>

<template>
    <Head title="Reviews · Admin" />

    <DashboardLayout area="admin" title="Reviews">
        <div class="max-w-4xl space-y-5">
            <p class="max-w-prose text-board-muted">
                Every review, newest first. Hide one that breaks the rules
                (abuse, personal details, spam, not about the product): it
                leaves the product page and the rating, and the shopper who
                wrote it sees your reason.
            </p>

            <nav aria-label="Filter reviews" class="min-w-0 max-w-full">
                <ul class="tab-row scroll-cue">
                    <li v-for="t in tabs" :key="t.key" class="shrink-0">
                        <Link
                            :href="
                                route('admin.reviews.index', {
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
                        for="admin-review-search"
                        class="mb-1.5 block font-semibold"
                        >Words, product or store</label
                    >
                    <TextInput
                        id="admin-review-search"
                        v-model="q"
                        type="search"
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

            <ul
                v-if="reviews.data.length"
                class="divide-y divide-board-line border border-board-line"
            >
                <li
                    v-for="review in reviews.data"
                    :key="review.id"
                    class="space-y-3 px-4 py-4 md:px-5"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2"
                    >
                        <div class="min-w-0">
                            <p class="font-semibold">
                                <a
                                    v-if="review.product_url"
                                    :href="review.product_url"
                                    class="hover:underline"
                                    >{{ review.product }}</a
                                >
                                <template v-else>{{ review.product }}</template>
                            </p>
                            <p class="text-sm text-board-muted">
                                {{ review.store }}
                            </p>
                        </div>
                        <Button
                            v-if="review.can_hide"
                            variant="secondary"
                            size="sm"
                            @click="openHide(review)"
                        >
                            Hide<span class="sr-only">
                                the review by {{ review.author }} of
                                {{ review.product }}</span
                            >
                        </Button>
                    </div>
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <StarRating :value="review.rating" />
                        <span class="text-sm"
                            >{{ review.author }}
                            <span class="text-board-muted"
                                >· {{ manilaDate(review.created_at) }}</span
                            ></span
                        >
                    </p>
                    <p
                        v-if="review.body"
                        class="max-w-prose whitespace-pre-line leading-relaxed"
                    >
                        {{ review.body }}
                    </p>
                    <p v-else class="text-sm text-board-muted">
                        Stars only, no words.
                    </p>
                    <div
                        v-if="review.reply"
                        class="border-l-4 border-tarp pl-3"
                    >
                        <p class="text-sm font-semibold">
                            Reply from {{ review.store }}
                        </p>
                        <p
                            class="max-w-prose whitespace-pre-line leading-relaxed"
                        >
                            {{ review.reply }}
                        </p>
                    </div>
                    <p
                        v-if="review.hidden"
                        class="flex max-w-prose items-start gap-2 bg-sun/30 px-3 py-2"
                    >
                        <EyeOff
                            class="mt-0.5 h-5 w-5 shrink-0"
                            aria-hidden="true"
                        />
                        <span
                            ><span class="font-semibold"
                                >Hidden by {{ review.hidden.by }},
                                {{ manilaDate(review.hidden.at) }}:</span
                            >
                            {{ review.hidden.reason }}</span
                        >
                    </p>
                </li>
            </ul>

            <p v-else class="text-board-muted">
                <template v-if="filters.q">
                    No reviews match “{{ filters.q }}”.
                    <Link
                        :href="route('admin.reviews.index')"
                        class="text-link ml-1"
                        >Show all</Link
                    >
                </template>
                <template v-else-if="filters.tab === 'hidden'"
                    >No hidden reviews.</template
                >
                <template v-else-if="filters.tab === 'low'"
                    >No 1 or 2 star reviews.</template
                >
                <template v-else
                    >No reviews yet. Shoppers can rate what they bought once the
                    parcel is delivered.</template
                >
            </p>

            <Pagination :page="reviews" noun="reviews" />
        </div>

        <Modal
            :show="target !== null"
            :title="target ? `Hide ${target.author}’s review` : undefined"
            max-width="xl"
            @close="close"
        >
            <form
                v-if="target"
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="hide"
            >
                <p class="leading-relaxed">
                    It leaves the page for {{ target.product }} and stops
                    counting toward its rating. {{ target.author }} still sees
                    it on their reviews page, with your reason. This can’t be
                    undone here.
                </p>
                <Field
                    v-slot="{ control }"
                    label="Reason"
                    hint="At least 10 characters. Written for the shopper."
                    :error="form.errors.reason"
                >
                    <TextareaInput
                        v-model="form.reason"
                        v-bind="control"
                        :rows="4"
                        maxlength="500"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="form.processing"
                        loading-label="Hiding…"
                    >
                        Hide review
                    </Button>
                    <Button variant="secondary" @click="close">Cancel</Button>
                </div>
            </form>
        </Modal>
    </DashboardLayout>
</template>
