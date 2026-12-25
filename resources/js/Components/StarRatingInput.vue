<script setup lang="ts">
import { CircleAlert, Star } from 'lucide-vue-next';
import { computed, ref, useId } from 'vue';

/*
 * Choose 1 to 5 stars. Native radios (arrow keys move between them), each
 * labelled "4 stars, Very good"; the chosen word shows beside the row.
 * Hovering previews the fill. 44px targets.
 */
const model = defineModel<number | null>({ required: true });

const props = defineProps<{
    legend: string;
    words: Record<number, string>;
    error?: string;
}>();

const name = `stars-${useId()}`;
const errorId = `${name}-error`;
const hovered = ref<number | null>(null);
const shown = computed(() => hovered.value ?? model.value ?? 0);
const word = computed(() =>
    model.value ? `${model.value} of 5: ${props.words[model.value]}` : '',
);
</script>

<template>
    <fieldset
        class="space-y-2"
        :aria-describedby="error ? errorId : undefined"
        :aria-invalid="error ? 'true' : undefined"
    >
        <legend class="font-semibold text-ink">{{ legend }}</legend>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <div class="-ml-1.5 flex" @mouseleave="hovered = null">
                <label
                    v-for="n in 5"
                    :key="n"
                    class="flex h-11 w-11 cursor-pointer items-center justify-center has-[:focus-visible]:outline has-[:focus-visible]:outline-focus has-[:focus-visible]:outline-offset-0"
                    @mouseenter="hovered = n"
                >
                    <input
                        v-model="model"
                        type="radio"
                        :name="name"
                        :value="n"
                        class="sr-only"
                    />
                    <span class="sr-only"
                        >{{ n }} {{ n === 1 ? 'star' : 'stars' }},
                        {{ words[n] }}</span
                    >
                    <Star
                        class="h-8 w-8 text-ink"
                        :class="n <= shown ? 'fill-rating' : 'fill-surface'"
                        :stroke-width="1.75"
                        aria-hidden="true"
                    />
                </label>
            </div>
            <p v-if="word" class="font-semibold" aria-hidden="true">
                {{ word }}
            </p>
        </div>
        <p
            v-if="error"
            :id="errorId"
            class="flex items-start gap-1.5 text-sm font-semibold text-danger"
        >
            <CircleAlert class="mt-px h-4 w-4 shrink-0" aria-hidden="true" />
            <span>{{ error }}</span>
        </p>
    </fieldset>
</template>
