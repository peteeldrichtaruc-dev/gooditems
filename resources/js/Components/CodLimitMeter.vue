<script setup lang="ts">
import Price from '@/Components/Price.vue';
import { Ban } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * How close a stall is to the most it may owe Gooditems. At the limit, its
 * items can't be paid by Cash on Delivery until it pays down what it owes.
 * The bar is backed by the sentence under it, so colour is never the only cue.
 */
const props = defineProps<{
    owedCents: number;
    limitCents: number;
    blocked: boolean;
}>();

const share = computed(() =>
    Math.min(100, Math.round((props.owedCents / props.limitCents) * 100)),
);
const pesos = (cents: number) =>
    new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(cents / 100);
</script>

<template>
    <div class="space-y-2">
        <p
            v-if="blocked"
            class="flex items-start gap-2 font-semibold text-price"
        >
            <Ban class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
            Cash on Delivery is off for your stall
        </p>
        <div
            role="meter"
            :aria-valuemin="0"
            :aria-valuemax="limitCents / 100"
            :aria-valuenow="Math.min(owedCents, limitCents) / 100"
            :aria-valuetext="`${pesos(owedCents)} owed of the ${pesos(limitCents)} limit`"
            aria-label="What you owe, against the Cash on Delivery limit"
            class="h-2 w-full max-w-md bg-board-line"
        >
            <div
                class="h-full"
                :class="blocked ? 'bg-price' : 'bg-ink'"
                :style="{ width: `${share}%` }"
            />
        </div>
        <p class="max-w-prose text-sm leading-relaxed">
            <template v-if="blocked">
                You owe <Price :cents="owedCents" class="font-semibold" />, at
                or over the <Price :cents="limitCents" /> a stall may owe, so
                shoppers can only pay for your items online. Pay what you owe
                down below <Price :cents="limitCents" /> and Cash on Delivery
                comes back on its own.
            </template>
            <template v-else>
                You owe <Price :cents="owedCents" class="font-semibold" /> of
                the <Price :cents="limitCents" /> a stall may owe. At
                <Price :cents="limitCents" />, shoppers can’t pay for your items
                by Cash on Delivery until you pay it down.
            </template>
        </p>
    </div>
</template>
