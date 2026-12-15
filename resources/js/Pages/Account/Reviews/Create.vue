<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StarRatingInput from '@/Components/StarRatingInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import Turnstile from '@/Components/Turnstile.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { ReviewFormItem } from '@/types/account';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/* Rate one thing you bought: stars (required), a few words (optional). */
const props = defineProps<{
    item: ReviewFormItem;
    words: Record<number, string>;
    bodyMax: number;
}>();

const turnstile = ref<InstanceType<typeof Turnstile> | null>(null);
const checking = ref(false);

const form = useForm<{
    rating: number | null;
    body: string;
    turnstile_token: string;
}>({ rating: null, body: '', turnstile_token: '' });

const remaining = computed(() => props.bodyMax - form.body.length);

// The stars are a fieldset: focus its first radio, not the fieldset.
const focusFirstError = () =>
    requestAnimationFrame(() => {
        const el = document.querySelector<HTMLElement>('[aria-invalid="true"]');
        const target = el?.matches('fieldset')
            ? el.querySelector<HTMLElement>('input')
            : el;
        target?.focus();
    });

async function submit() {
    if (checking.value || form.processing) return; // no double submits
    checking.value = true;
    await turnstile.value?.whenReady();
    checking.value = false;

    form.post(route('account.reviews.store', props.item.id), {
        preserveScroll: 'errors',
        onError: focusFirstError,
        // Tokens work once: get a fresh one after every attempt.
        onFinish: () => turnstile.value?.reset(),
    });
}
</script>

<template>
    <Head :title="`Rate ${item.name}`" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-12">
            <Link
                :href="route('account.orders.show', item.order_number)"
                class="text-link inline-flex items-center gap-1 text-kraft-ink"
            >
                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                Order {{ item.order_number }}
            </Link>
            <h1 class="sign mt-3 text-balance text-4xl md:text-5xl">
                How was it?
            </h1>

            <form class="board mt-6" novalidate @submit.prevent="submit">
                <div
                    class="flex items-center gap-4 border-b-2 border-ink px-5 py-4 md:px-8"
                >
                    <div class="w-16 shrink-0 border-2 border-ink">
                        <ProductImage
                            :src="item.image_url"
                            :alt="item.name"
                            :icon="categoryIcon(item.category_icon)"
                        />
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold leading-snug">
                            {{ item.name }}
                        </p>
                        <p class="text-sm text-board-muted">
                            From {{ item.store_name
                            }}<template v-if="item.delivered_at"
                                >, delivered {{ item.delivered_at }}</template
                            >
                        </p>
                    </div>
                </div>

                <div class="space-y-6 px-5 py-6 md:px-8">
                    <StarRatingInput
                        v-model="form.rating"
                        legend="Your rating"
                        :words="words"
                        :error="form.errors.rating"
                    />

                    <Field
                        v-slot="{ control }"
                        label="Tell other shoppers about it"
                        hint="What you liked, how it’s held up, whether it matched the photos. Your first name and last initial show with it."
                        :error="form.errors.body"
                        optional
                    >
                        <TextareaInput
                            v-model="form.body"
                            v-bind="control"
                            :rows="5"
                            :maxlength="bodyMax"
                        />
                    </Field>
                    <p
                        v-if="remaining < 200"
                        class="-mt-4 text-sm text-board-muted"
                        aria-live="polite"
                    >
                        {{ remaining }} characters left
                    </p>

                    <Turnstile
                        ref="turnstile"
                        v-model="form.turnstile_token"
                        :error="form.errors.turnstile_token"
                        action="review"
                        appearance="always"
                    />

                    <div class="space-y-4">
                        <p
                            v-if="form.hasErrors"
                            role="alert"
                            class="font-semibold text-ink"
                        >
                            Some details need fixing. They’re marked in red
                            above.
                        </p>
                        <p class="text-sm text-board-muted">
                            Ratings can’t be changed once posted. The stall can
                            reply once.
                        </p>
                        <Button
                            type="submit"
                            :loading="checking || form.processing"
                            loading-label="Posting…"
                        >
                            Post your rating
                        </Button>
                    </div>
                </div>
            </form>
        </div>
    </StorefrontLayout>
</template>
