<script setup lang="ts">
import Button from '@/Components/Button.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StarRating from '@/Components/StarRating.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { Paginated } from '@/types';
import type { OwnReview, ReviewableItem } from '@/types/account';
import { Head, Link } from '@inertiajs/vue3';
import { EyeOff, Star } from 'lucide-vue-next';

/* Things waiting for a rating, then the reviews you've written. */
defineProps<{
    toRate: ReviewableItem[];
    reviews: Paginated<OwnReview>;
}>();
</script>

<template>
    <Head title="Your reviews" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-market px-4 py-8 md:px-6 md:py-12">
            <h1 class="sign text-4xl md:text-5xl">Your reviews</h1>

            <EmptyState
                v-if="!toRate.length && !reviews.data.length"
                class="mt-8"
                :icon="Star"
                title="Nothing to rate yet"
                body="Once a parcel is delivered, you can rate what was in it here. Your rating helps other shoppers and the stall."
                :action-href="route('account.orders.index')"
                action-label="Your orders"
            />

            <template v-else>
                <section
                    v-if="toRate.length"
                    aria-labelledby="to-rate"
                    class="mt-6"
                >
                    <h2 id="to-rate" class="sign text-3xl">
                        Waiting for your rating
                    </h2>
                    <ul
                        class="board mt-3 divide-y divide-dashed divide-board-line"
                    >
                        <li
                            v-for="item in toRate"
                            :key="item.id"
                            class="flex flex-wrap items-center gap-3 px-4 py-3"
                        >
                            <div class="w-12 shrink-0 border-2 border-ink">
                                <ProductImage
                                    :src="item.image_url"
                                    :alt="item.name"
                                    :icon="categoryIcon(item.category_icon)"
                                />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold leading-snug">
                                    {{ item.name }}
                                </p>
                                <p
                                    v-if="item.delivered_at"
                                    class="text-sm text-board-muted"
                                >
                                    Delivered {{ item.delivered_at }}
                                </p>
                            </div>
                            <Button
                                variant="secondary"
                                :href="route('account.reviews.create', item.id)"
                                :aria-label="`Rate ${item.name}`"
                            >
                                Rate it
                            </Button>
                        </li>
                    </ul>
                </section>

                <section aria-labelledby="written" class="mt-10">
                    <h2 id="written" class="sign text-3xl">
                        What you’ve written
                    </h2>
                    <p v-if="!reviews.data.length" class="mt-3 text-kraft-ink">
                        You haven’t rated anything yet.
                    </p>
                    <ul v-else class="mt-3 space-y-4">
                        <li
                            v-for="review in reviews.data"
                            :key="review.id"
                            class="board"
                        >
                            <div
                                class="flex items-center gap-3 border-b-2 border-ink px-4 py-3"
                            >
                                <div class="w-12 shrink-0 border-2 border-ink">
                                    <ProductImage
                                        :src="review.image_url"
                                        :alt="review.name"
                                        :icon="
                                            categoryIcon(review.category_icon)
                                        "
                                    />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <Link
                                        v-if="review.slug"
                                        :href="
                                            route('products.show', review.slug)
                                        "
                                        class="font-semibold leading-snug hover:underline"
                                        >{{ review.name }}</Link
                                    >
                                    <p
                                        v-else
                                        class="font-semibold leading-snug"
                                    >
                                        {{ review.name }}
                                    </p>
                                    <p class="text-sm text-board-muted">
                                        {{ review.store_name }}
                                    </p>
                                </div>
                            </div>
                            <div class="space-y-3 px-4 py-4">
                                <p
                                    class="flex flex-wrap items-center gap-x-3 gap-y-1"
                                >
                                    <StarRating
                                        :value="review.rating"
                                        size="md"
                                    />
                                    <span class="text-sm text-board-muted"
                                        >Posted {{ review.created_at }}</span
                                    >
                                </p>
                                <p
                                    v-if="review.body"
                                    class="whitespace-pre-line leading-relaxed"
                                >
                                    {{ review.body }}
                                </p>
                                <p
                                    v-if="review.hidden_reason"
                                    class="flex items-start gap-2 border-2 border-ink bg-sun/30 px-3 py-2"
                                >
                                    <EyeOff
                                        class="mt-0.5 h-5 w-5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span
                                        ><span class="font-semibold"
                                            >Hidden by our team:</span
                                        >
                                        {{ review.hidden_reason }} Only you can
                                        see it.</span
                                    >
                                </p>
                                <div
                                    v-if="review.reply"
                                    class="border-l-4 border-tarp pl-3"
                                >
                                    <p class="text-sm font-semibold">
                                        Reply from {{ review.store_name }}
                                    </p>
                                    <p
                                        class="whitespace-pre-line leading-relaxed"
                                    >
                                        {{ review.reply }}
                                    </p>
                                </div>
                            </div>
                        </li>
                    </ul>
                    <Pagination :page="reviews" noun="reviews" class="mt-6" />
                </section>
            </template>
        </div>
    </StorefrontLayout>
</template>
