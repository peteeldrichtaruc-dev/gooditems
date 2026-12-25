<script setup lang="ts">
/*
 * An on/off setting that takes effect when its form is saved. A native
 * checkbox with role="switch" (Space toggles it, screen readers say "on" or
 * "off"), drawn as a square-cornered track with an ink knob. The default slot
 * is the setting's name; the optional #hint slot sits under it, lined up with
 * the name, and is read with it.
 */
defineOptions({ inheritAttrs: false });

const on = defineModel<boolean>({ required: true });

const props = defineProps<{ id: string }>();
const hintId = `${props.id}-hint`;
</script>

<template>
    <label class="group flex min-h-11 cursor-pointer items-start gap-3">
        <input
            v-model="on"
            type="checkbox"
            role="switch"
            class="sr-only"
            :id="id"
            :aria-describedby="$slots.hint ? hintId : undefined"
            v-bind="$attrs"
        />
        <span
            aria-hidden="true"
            class="relative mt-0.5 inline-flex h-7 w-12 shrink-0 rounded-full border border-control bg-tile transition-colors duration-feedback group-has-[input:checked]:bg-brand group-has-[input:focus-visible]:outline group-has-[input:focus-visible]:outline-focus group-has-[input:focus-visible]:outline-offset-2 group-has-[input:focus-visible]:outline-ink motion-reduce:transition-none"
        >
            <span
                class="absolute left-0.5 top-0.5 h-[1.375rem] w-[1.375rem] rounded-full bg-muted transition-transform duration-feedback group-has-[input:checked]:translate-x-5 group-has-[input:checked]:bg-white motion-reduce:transition-none"
            />
        </span>
        <span class="min-w-0 space-y-1">
            <span class="block font-semibold"><slot /></span>
            <span
                v-if="$slots.hint"
                :id="hintId"
                class="block max-w-prose text-sm leading-relaxed text-muted"
                ><slot name="hint"
            /></span>
        </span>
    </label>
</template>
