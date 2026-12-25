<script setup lang="ts">
import { Minus, Plus } from 'lucide-vue-next';
import { useId } from 'vue';

/*
 * Quantity stepper: − / number / +, clamped to 1..max. The buttons are 44px
 * targets; the field takes typing too. Disabled (e.g. sold out) greys it all.
 */
const quantity = defineModel<number>({ required: true });

const props = withDefaults(
    defineProps<{
        max: number;
        label?: string;
        disabled?: boolean;
        /** Keep the label for screen readers only (e.g. in basket rows). */
        hideLabel?: boolean;
    }>(),
    { label: 'Quantity', disabled: false, hideLabel: false },
);

const id = `qty-${useId()}`;

function set(value: number) {
    quantity.value = Math.min(
        Math.max(1, Math.round(value) || 1),
        Math.max(1, props.max),
    );
}
</script>

<template>
    <div>
        <label
            :for="id"
            :class="hideLabel ? 'sr-only' : 'mb-1.5 block font-semibold'"
            >{{ label }}</label
        >
        <div
            class="inline-flex items-stretch overflow-hidden rounded-full border border-control bg-surface"
        >
            <button
                type="button"
                class="flex h-11 w-11 items-center justify-center hover:bg-tile disabled:cursor-not-allowed disabled:text-muted disabled:hover:bg-transparent"
                :disabled="disabled || quantity <= 1"
                @click="set(quantity - 1)"
            >
                <Minus class="h-5 w-5" aria-hidden="true" />
                <span class="sr-only">One fewer</span>
            </button>
            <input
                :id="id"
                type="number"
                inputmode="numeric"
                min="1"
                :max="max"
                :value="quantity"
                :disabled="disabled"
                class="tnum w-14 border-x border-y-0 border-line-strong bg-surface text-center font-semibold [appearance:textfield] focus:ring-0 disabled:text-muted [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                @change="set(Number(($event.target as HTMLInputElement).value))"
            />
            <button
                type="button"
                class="flex h-11 w-11 items-center justify-center hover:bg-tile disabled:cursor-not-allowed disabled:text-muted disabled:hover:bg-transparent"
                :disabled="disabled || quantity >= max"
                @click="set(quantity + 1)"
            >
                <Plus class="h-5 w-5" aria-hidden="true" />
                <span class="sr-only">One more</span>
            </button>
        </div>
    </div>
</template>
