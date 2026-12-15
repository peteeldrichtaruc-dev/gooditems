<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Skeleton from '@/Components/Skeleton.vue';
import StarRating from '@/Components/StarRating.vue';
import type { PublicReview, RatingSummary } from '@/types/storefront';
import { Deferred, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/*
 * A product's ratings: the average and a 5-to-1 breakdown (server-rendered),
 * then the reviews, newest first, loaded right after the page. "Show more"
 * asks for 10 more at a time.
 */
const props = defineProps<{
    rating:
        | (RatingSummary & { breakdown: { stars: number; count: number }[] })
        | null;
    reviews?: PublicReview[];
    storeName: string;
}>();

const share = (count: number) =>
    props.rating ? `${Math.round((count / props.rating.count) * 100)}%` : '0%';

const more = computed(
    () =>
        props.reviews !== undefined &&
        props.rating !== null &&
        props.reviews.length < props.rating.count,
);
const loadingMore = ref(false);

function showMore() {
    if (loadingMore.value || !props.reviews) return;
    router.reload({
        only: ['reviews'],
        data: { reviews: props.reviews.length + 10 },
        onStart: () => (loadingMore.value = true),
        onFinish: () => (loadingMore.value = false),
    });
}
</script>

<template>
    <section
        id="reviews"
        aria-labelledby="reviews-title"
        class="mt-14 scroll-mt-6"
    >
        <h2 id="reviews-title" class="sign text-4xl md:text-5xl">
            What shoppers say
        </h2>

        <p v-if="!rating" class="mt-3 max-w-prose text-kraft-ink">
            No ratings yet. Only shoppers whose parcel was delivered can rate
            this, so every rating here comes from a real order.
        </p>

        <div
            v-else
            class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start lg:gap-8"
        >
            <!-- The average and how the stars break down -->
            <div class="board p-5">
                <p class="flex items-end gap-3">
                    <span
                        class="font-sign text-6xl font-extrabold leading-none"
                        >{{ rating.average.toFixed(1) }}</span
                    >
                    <span class="pb-1">
                        <StarRating :value="rating.average" size="md" />
                        <span class="block text-sm text-board-muted"
                            >{{ rating.count }}
                            {{
                                rating.count === 1 ? 'rating' : 'ratings'
                            }}</span
                        >
                    </span>
                </p>
                <ul
                    class="mt-5 space-y-2"
                    aria-label="How the stars break down"
                >
                    <li
                        v-for="row in rating.breakdown"
                        :key="row.stars"
                        class="flex items-center gap-3 text-sm"
                    >
                        <span class="w-14 shrink-0"
                            >{{ row.stars }}
                            {{ row.stars === 1 ? 'star' : 'stars' }}</span
                        >
                        <span
                            class="h-3 flex-1 border-2 border-ink bg-board"
                            aria-hidden="true"
                        >
                            <span
                                class="block h-full bg-sun"
                                :style="{ width: share(row.count) }"
                            />
                        </span>
                        <span class="w-8 shrink-0 text-right tabular-nums">{{
                            row.count
                        }}</span>
                    </li>
                </ul>
                <p class="mt-5 text-sm text-board-muted">
                    Only shoppers whose parcel was delivered can rate.
                </p>
            </div>

            <!-- The reviews -->
            <div class="lg:col-span-2">
                <Deferred data="reviews">
                    <template #fallback>
                        <ul class="space-y-4" aria-busy="true">
                            <li
                                v-for="n in 2"
                                :key="n"
                                class="board space-y-3 p-5"
                            >
                                <Skeleton variant="line" class="w-28" />
                                <p class="font-semibold">
                                    <Skeleton variant="text" class="w-40" />
                                </p>
                                <p class="leading-relaxed">
                                    <Skeleton variant="text" class="w-full" />
                                    <Skeleton variant="text" class="w-2/3" />
                                </p>
                            </li>
                        </ul>
                        <p class="sr-only" role="status">Loading reviews…</p>
                    </template>

                    <ul class="space-y-4" :aria-busy="loadingMore">
                        <li
                            v-for="review in reviews"
                            :key="review.id"
                            class="board space-y-3 p-5"
                        >
                            <p
                                class="flex flex-wrap items-center gap-x-3 gap-y-1"
                            >
                                <StarRating :value="review.rating" size="md" />
                                <span class="text-sm text-board-muted">{{
                                    review.created_at
                                }}</span>
                            </p>
                            <p class="font-semibold">
                                {{ review.author }}
                                <span class="font-normal text-board-muted">
                                    · Bought {{ review.bought_at }}</span
                                >
                            </p>
                            <p
                                v-if="review.body"
                                class="max-w-prose whitespace-pre-line leading-relaxed"
                            >
                                {{ review.body }}
                            </p>
                            <div
                                v-if="review.reply"
                                class="border-l-4 border-tarp pl-3"
                            >
                                <p class="text-sm font-semibold">
                                    Reply from {{ storeName }}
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
                        </li>
                    </ul>
                    <div v-if="more" class="mt-6">
                        <Button
                            variant="secondary"
                            :loading="loadingMore"
                            loading-label="Loading…"
                            @click="showMore"
                        >
                            Show more reviews
                        </Button>
                    </div>
                </Deferred>
            </div>
        </div>
    </section>
</template>
