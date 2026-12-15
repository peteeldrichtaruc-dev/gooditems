<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Pagination from '@/Components/Pagination.vue';
import StarRating from '@/Components/StarRating.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import type { VendorReviewRow } from '@/types/vendor';
import { Link, useForm } from '@inertiajs/vue3';
import { MessageSquareText } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

/*
 * The stall's reviews, newest first, with one reply each. "Waiting for a
 * reply" is the to-do list. One reply form open at a time.
 */
type Tab = 'all' | 'unreplied';

defineProps<{
    tab: Tab;
    counts: Record<Tab, number>;
    reviews: Paginated<VendorReviewRow>;
    replyMax: number;
}>();

const tabs: { key: Tab; label: string }[] = [
    { key: 'all', label: 'All' },
    { key: 'unreplied', label: 'Waiting for a reply' },
];

const openId = ref<number | null>(null);
const form = useForm({ reply: '' });

async function open(id: number) {
    openId.value = id;
    form.reset();
    form.clearErrors();
    await nextTick();
    document.getElementById(`reply-${id}`)?.focus();
}

function close(id: number) {
    openId.value = null;
    nextTick(() => document.getElementById(`reply-btn-${id}`)?.focus());
}

function send(id: number) {
    if (form.processing) return; // no double submits
    form.put(route('vendor.reviews.reply', id), {
        preserveScroll: true,
        onSuccess: () => {
            openId.value = null;
            form.reset();
        },
        onError: () => document.getElementById(`reply-${id}`)?.focus(),
    });
}
</script>

<template>
    <DashboardLayout area="vendor" title="Reviews">
        <div v-if="counts.all" class="max-w-4xl space-y-5">
            <nav aria-label="Filter reviews" class="min-w-0 max-w-full">
                <ul class="tab-row scroll-cue">
                    <li v-for="t in tabs" :key="t.key" class="shrink-0">
                        <Link
                            :href="
                                route('vendor.reviews.index', {
                                    tab: t.key === 'all' ? undefined : t.key,
                                })
                            "
                            class="flex h-11 items-center gap-2 border-b-2 px-3 font-semibold"
                            :class="
                                tab === t.key
                                    ? 'border-ink text-ink'
                                    : 'border-transparent text-board-muted hover:text-ink'
                            "
                            :aria-current="tab === t.key ? 'page' : undefined"
                        >
                            {{ t.label }}
                            <span
                                class="tnum text-sm"
                                :class="
                                    t.key === 'unreplied' &&
                                    counts.unreplied > 0
                                        ? 'bg-sun px-1.5 text-ink'
                                        : 'font-normal'
                                "
                                >{{
                                    t.key === 'unreplied' &&
                                    counts.unreplied > 0
                                        ? counts.unreplied
                                        : `(${counts[t.key]})`
                                }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </nav>

            <p v-if="!reviews.data.length" class="text-board-muted">
                Every review has a reply.
                <Link :href="route('vendor.reviews.index')" class="text-link"
                    >Show all reviews</Link
                >
            </p>

            <ul
                v-else
                class="divide-y divide-board-line border border-board-line"
            >
                <li
                    v-for="review in reviews.data"
                    :key="review.id"
                    class="space-y-3 px-4 py-4 md:px-5"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
                    >
                        <p class="min-w-0 font-semibold">
                            <a
                                v-if="review.product_url"
                                :href="review.product_url"
                                class="hover:underline"
                                >{{ review.product }}</a
                            >
                            <template v-else>{{ review.product }}</template>
                        </p>
                        <p class="text-sm text-board-muted">
                            Order {{ review.order_number }}
                        </p>
                    </div>
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <StarRating :value="review.rating" />
                        <span class="text-sm"
                            >{{ review.author }}
                            <span class="text-board-muted"
                                >· {{ review.created_at }}</span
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
                            Your reply
                            <span class="font-normal text-board-muted"
                                >· {{ review.replied_at }}</span
                            >
                        </p>
                        <p
                            class="max-w-prose whitespace-pre-line leading-relaxed"
                        >
                            {{ review.reply }}
                        </p>
                    </div>

                    <form
                        v-else-if="review.can_reply && openId === review.id"
                        class="max-w-prose space-y-3"
                        novalidate
                        @submit.prevent="send(review.id)"
                    >
                        <Field
                            v-slot="{ control }"
                            :id="`reply-${review.id}`"
                            label="Your reply"
                            hint="Shown under the review on the product page, and emailed to the shopper. You can reply once, and it can’t be changed."
                            :error="form.errors.reply"
                        >
                            <TextareaInput
                                v-model="form.reply"
                                v-bind="control"
                                :rows="3"
                                :maxlength="replyMax"
                            />
                        </Field>
                        <div class="flex flex-wrap gap-3">
                            <Button
                                type="submit"
                                :loading="form.processing"
                                loading-label="Posting…"
                            >
                                Post reply
                            </Button>
                            <Button
                                variant="secondary"
                                :disabled="form.processing"
                                @click="close(review.id)"
                            >
                                Cancel
                            </Button>
                        </div>
                    </form>

                    <Button
                        v-else-if="review.can_reply"
                        :id="`reply-btn-${review.id}`"
                        variant="secondary"
                        @click="open(review.id)"
                    >
                        Reply
                    </Button>
                </li>
            </ul>

            <Pagination :page="reviews" noun="reviews" />
        </div>

        <div
            v-else
            class="flex max-w-3xl flex-wrap items-start gap-4 border border-board-line px-5 py-6"
        >
            <MessageSquareText
                class="mt-0.5 h-6 w-6 shrink-0 text-board-muted"
                stroke-width="1.75"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1 space-y-1">
                <p class="font-semibold">No reviews yet</p>
                <p class="max-w-prose text-board-muted">
                    Shoppers can rate what they bought once you mark the parcel
                    as delivered. Their reviews show up here, and you can reply
                    to each one once.
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>
